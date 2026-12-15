# 18 – User Guide

## Purpose

Explains, step by step, how CPSU employees and administrators use CPSU ONE.

## Scope

- **Part A** is for every employee.
- **Part B** is for office administrators and system administrators.

Screens and labels match the current version. Features that are not built yet are listed at the end.

## Requirements served

FR-01 to FR-62 (doc 02), from the user's point of view.

---

## Part A – For every employee

### A1. Getting your account

- There is **no sign-up page**. Your CPSU ONE administrator creates your account.
- You will receive an email with a link to **set your password**. Open it, choose a password, and confirm it.
- If the link has expired, go to the sign-in page, choose **Forgot your password?**, and enter your institutional email to receive a new link.

### A2. Signing in

1. Open the CPSU ONE address given by your administrator.
2. Select **Sign in with your CPSU Google account** if it is shown, or enter your email and CPSU ONE password and select **Sign in**. If you added a passkey, you can use **Sign in with a passkey** instead.
3. If you turned on two-factor authentication, enter the 6-digit code from your authenticator app.

After 5 wrong attempts within a minute, you must wait before trying again. If your account has been deactivated you cannot sign in; contact your administrator.

### A3. Finding your way around

- **On a computer or tablet:** use the **left sidebar**: Dashboard, Services, Updates, My Profile, Help. Select the panel icon to collapse it. Your name at the bottom of the sidebar opens **Settings** and **Sign out**.
- **On a phone:** use the **bottom bar**: Home, Favorites, **Services** (the large button in the middle), Updates, Account. **Account** holds your profile, settings, Help and **Sign out**.

### A4. The dashboard

The **Dashboard** shows:

- your name, office and campus, and today's date;
- a **search** box for services;
- shortcuts to your first four services, and **More** for all of them;
- featured news from the CPSU website;
- how many updates you have not read, and how many favorites you have;
- **Your services**: the ones you opened recently come first; filter them by category;
- **Updates**: the latest announcements for you.

If it says your profile has not been completed, contact your administrator.

### A5. Opening a university system

1. Select **Services**.
2. Find the system: search by name, code or description, or choose a category.
3. Select **Open**. Some systems open inside CPSU ONE as a tab at the top of the page (use **Open in new tab** if one does not load); others open in a new browser tab.
4. If the system asks you to sign in, sign in as usual. CPSU ONE does not know or store your passwords for other systems.

Things to know:

- You only see the systems you are allowed to use. If a system you need is missing, ask your administrator for access.
- A system marked **Under maintenance** shows **Unavailable** instead of **Open**. Try again later.
- Every time you open a system through CPSU ONE, the visit is recorded for security.

### A6. Favorites

Select the **star** on any system card to add it to your favorites; select it again to remove it. Favorites appear first on your dashboard.

### A7. Updates (announcements)

1. Select **Updates**.
2. Unread announcements have a dot next to the title. Select one to read it; it is then marked as read.
3. You see announcements for the whole university and for your own campus or office. Expired announcements disappear automatically.

### A8. Your profile

Select **My Profile** (or **Account** on a phone) to see your employee number, campus, office, category, position and official contact number.

You cannot change these details yourself. To correct anything, contact the person or office named on that page.

### A9. Security settings

**Settings → Security** lets you:

- change your password (you must enter the current one)
- turn on **two-factor authentication** (scan the QR code with an authenticator app, then keep your recovery codes somewhere safe)
- add a **passkey** to sign in with your device's fingerprint, face or PIN.

### A10. Installing CPSU ONE on your phone or computer

- **Android (Chrome):** open CPSU ONE, then tap **Install app** (or menu ⋮ → **Install app** / **Add to Home screen**).
- **iPhone or iPad (Safari):** tap **Share** → **Add to Home Screen** → **Add**. You may need to sign in once more inside the installed app.
- **Computer (Chrome or Edge):** select the install icon at the right of the address bar.

The installed app always loads fresh information, so it needs an internet connection. When you are offline it shows a "You are offline" page; nothing about you is stored on the device.

### A11. Signing out

Open the user menu (or **Account** on a phone) and select **Sign out**, especially on shared computers.

---

## Part B – For administrators

The **Administration** section of the sidebar shows only the areas your role allows (doc 08). Every change you make is recorded in the audit log.

### B1. Employees (permission: manage users)

**Create an account**

1. Go to **Administration → Employees → New account**.
2. Fill in the **Full name**, **Institutional email**, **Employee number**, **Category**, **Campus**, **Office**, **Position**, **Employment status** and **Official contact number**.
3. Under **Portal roles**, tick the roles. Roles control CPSU ONE only; they do not grant access to other systems. You can only give roles whose permissions you have yourself.
4. Select **Create account**. The employee receives an email to set their password. You never see or choose their password.

**Edit or deactivate an account**

1. Find the employee with **Search name, email or employee number**, then select **Edit**.
2. Change the details, roles or **Account status**, then select **Save changes**.

Setting the status to **Inactive** blocks sign-in and signs the person out on their next action. You cannot deactivate your own account.

### B2. Campuses & Offices (permission: manage organization)

1. Go to **Administration → Campuses & Offices**.
2. Use **Add campus** (code and name) and **Add office** (campus, code and name).
3. Select **Deactivate** (or **Activate**) on a row to take a campus or office out of use. Nothing is deleted, so employee records and history stay intact. Renaming is not available in the screen yet.

### B3. System Directory (permission: manage systems)

**Register a system**

1. Go to **Administration → System Directory → Register system**.
2. Enter the **System code**, **Name**, **Application URL** (must start with `https://` or `http://`), **Description**, **Category**, **Icon** and the responsible office.
3. Choose **Who can open it**:
    - **All employees**: every active employee sees it.
    - **Assigned employees only**: only people you grant (below).
4. Set the **Status** (Active, Under maintenance, Retired) and the planned **Integration method**. Today every system is opened by a secure link; other methods are only recorded for planning.
5. Save.

**Grant or revoke access** (for "Assigned employees only")

1. Select **Manage** on the system.
2. Under **Assigned employees**, type the employee's email and select **Grant access**.
3. To remove someone, select **Revoke access** next to their name and confirm.

Granting access in CPSU ONE does not create an account in the target system. The employee still needs an account there.

### B4. Announcements (permission: manage announcements)

1. Go to **Administration → Manage announcements → New announcement**.
2. Enter the **Title**, **Message** (shown exactly as typed), and **Category** (General, Advisory, Emergency, Event).
3. Choose the audience:
    - select nothing for a **university-wide** announcement; or
    - tick campuses (everyone on that campus) and/or offices (only that office).
4. Set **Publish at**. Leave it empty to save a **draft** that nobody sees yet. Optionally set **Expires at**.
5. Select **Save announcement**.

Use **Edit** to change an announcement, and **Delete announcement** to remove it. The list shows how many employees have read each one.

### B5. Audit Logs (permission: view audit logs)

1. Go to **Administration → Audit Logs**.
2. The **Activity** tab shows who did what: account changes, role changes, system access, announcements and system launches. Search by action, for example `user.created` or `system.launched`.
3. The **Sign-ins** tab shows successful sign-ins, sign-outs and failed attempts, with IP address and browser. Search by email.

Logs cannot be edited or deleted from the app. Passwords are never recorded.

---

## Not available yet

These features are planned (doc 15):

- notifications
- employee directory
- helpdesk
- the transaction center
- single sign-on with the university account
- push notifications.

## Dependencies

A modern browser (current Chrome, Edge, Firefox or Safari) and an internet connection.

## Pending decisions

- The support contact shown to employees (currently "your administrator").
- Whether the guide is needed in Filipino or Hiligaynon.
