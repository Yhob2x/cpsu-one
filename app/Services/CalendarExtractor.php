<?php

namespace App\Services;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use App\Models\CalendarEvent;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Reads a printed CPSU calendar of activities (image or PDF) with Claude and returns its dated entries.
 * Recurring rules ("DTR every 5th working day") are not returned: CalendarSeeder::monthly() computes those.
 */
class CalendarExtractor
{
    private const PROMPT = <<<'TXT'
        This is the CPSU (Central Philippines State University) calendar of activities for fiscal year %d.
        List every dated entry in it: holidays, special non-working days, entrance exams per campus, enrollment,
        start of classes, exams, commencement, PR system deadlines, syllabus/TOS/grades deadlines, D/IPC and D/IPCR
        deadlines, and other important dates.

        Rules:
        - category: "holiday" for regular holidays, "special" for special non-working days, "academic" for entrance exams,
          enrollment, start of classes, exams and commencement, "deadline" for submissions and PR deadlines, "event" for the rest.
        - title: short and clear, prefixed with its group where that helps, e.g. "Entrance Exam – Hinigaran",
          "Midterm Exam – 2nd Sem SY 26-27", "PR for Common Supplies (Income) Q1, Q2". Keep the printed wording otherwise.
        - starts_on / ends_on as YYYY-MM-DD; ends_on is null for a one-day entry. A range like "Feb 2-13" is one entry.
        - Two dates for the same item ("U-Week Planning - Jan. 26; June 9") are two entries.
        - Leave out recurring rules without a fixed date ("every month", "every other month", "MWF Jan.-March"),
          and notes about dates in other years.
        TXT;

    /** @return list<array{category: string, title: string, starts_on: string, ends_on: ?string}> */
    public function extract(UploadedFile $file, int $year): array
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $source = $file->getMimeType() === 'application/pdf'
            ? ['type' => 'document', 'source' => ['type' => 'base64', 'mediaType' => 'application/pdf', 'data' => base64_encode($bytes)]]
            : ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => 'image/jpeg', 'data' => base64_encode(self::shrink($bytes))]];

        $date = ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$'];
        $message = (new Client(apiKey: config('services.anthropic.key')))->beta->messages->create(
            model: config('services.anthropic.model'),
            maxTokens: 16000,
            betas: ['server-side-fallback-2026-07-01'],
            fallbacks: 'default',
            messages: [['role' => 'user', 'content' => [$source, ['type' => 'text', 'text' => sprintf(self::PROMPT, $year)]]]],
            outputConfig: ['format' => ['type' => 'json_schema', 'schema' => [
                'type' => 'object',
                'properties' => ['entries' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'category' => ['type' => 'string', 'enum' => array_keys(CalendarEvent::CATEGORIES)],
                        'title' => ['type' => 'string'],
                        'starts_on' => $date,
                        'ends_on' => ['anyOf' => [$date, ['type' => 'null']]],
                    ],
                    'required' => ['category', 'title', 'starts_on', 'ends_on'],
                    'additionalProperties' => false,
                ]]],
                'required' => ['entries'],
                'additionalProperties' => false,
            ]]],
        );

        if ($message->stopReason !== 'end_turn') {
            throw new RuntimeException("Calendar extraction stopped: {$message->stopReason}");
        }

        foreach ($message->content as $block) {
            if ($block instanceof BetaTextBlock) {
                return json_decode($block->text, true, flags: JSON_THROW_ON_ERROR)['entries'];
            }
        }

        throw new RuntimeException('Calendar extraction returned no text.');
    }

    /** The API refuses images over 8000px or 5 MB (a printed calendar scan is often 10000px): JPEG, longest edge 2400px. */
    private static function shrink(string $bytes): string
    {
        ini_set('memory_limit', '1G'); // a decoded 10000×6666 scan alone is ~270 MB
        $image = imagecreatefromstring($bytes) ?: throw new RuntimeException('Unreadable image.');
        $scale = min(1, 2400 / max(imagesx($image), imagesy($image)));
        $image = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale), IMG_BICUBIC) ?: throw new RuntimeException('Unreadable image.');

        ob_start();
        imagejpeg($image, null, 90);

        return (string) ob_get_clean();
    }
}
