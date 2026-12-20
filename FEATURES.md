# Barangay Smart System — Feature List

This list covers every feature that exists in the system today, checked against the actual code (pages, buttons, saving logic and permissions). Planned or "idea" features are not included.

**Not covered here:** the Budgeting module (budgets, vouchers, cash advances, suppliers, liquidation and related reports). The home dashboard also shows a few budget charts; those are left out as well.

---

## Who can do what (user roles)

The system comes with three roles. An administrator can also create new roles and choose exactly which permissions each one has.

| Role | What they can do |
|---|---|
| **Super Admin** | Everything, including users, roles and settings. |
| **Staff** | Can view every module. Can add and edit citizens, households, documents, blotter cases, ordinances and resolutions, health check-ups (without giving medicines from stock), Education Assistance programs and students (without approving or releasing), ayuda (including releasing on distribution day), BDRRM evacuee check-in, events and tags, export citizen lists, and print or export attendance. Cannot create attendances or fix their time logs, delete anything, archive/restore or put citizens on hold, void documents, change inventory, change settings, or manage users and roles. |
| **Viewer** | Can view every module except health records, but cannot add, change or delete anything. |
| **Custom roles** | Built by the administrator on the Roles page by ticking permissions per module (view / add / edit / delete, plus special ones like export, archive, hold and void). |

Extra control for documents: each document type can be limited to certain roles (for example, only some staff may issue a Barangay Clearance). A role can instead be given "All document types, including ones added later", so new types need no role changes. Only existing document types are listed; inactive ones are marked.

Note: Staff and Viewer can open the Users, Roles, Settings and Activity Log pages in read-only mode. If that is not wanted, remove those "view" permissions from the role.

Side menu groups: **Dashboard**, **Barangay** (Citizen, Resident Requests, Blotter, Ordinances), **Services** (Documents, Health, Ayuda, Education Assistance), **Operations** (Events, Attendance, Inventory, BDRRM), **System**; a group title shows only when the role can open something in it. Menu and buttons follow the permissions: a sidebar link shows only when the role may open that page, and Add / Edit / Delete / Print / Export buttons show only with the matching permission (pages without the edit permission are view only). The Settings link appears for anyone who may open any Settings section (including only Paper Templates, the ID Template or Login History) and lands on the first one they may open. Registration Links, Kiosks and Backups stay Super Admin only.

---

## Modules

Status key: **Complete** = works end to end. **Partially working** = usable, but part of it is missing or has a known problem. **Unfinished** = only partly built.

### 1. Login & User Accounts
**Features**
- Log in and log out with email and password, with a "remember me" option.
- Forgot password (link on the login page): sends a barangay-branded email with a link to set a new password (works once, for 60 minutes).
- Each user can edit their own name, email and password (My Profile).
- Administrator can add users, assign their role, edit them, and switch them active or inactive.
- **Reset password** (key button in Users, needs the Users → reset permission): emails the user a link to set a new password. If email isn't set up, the admin gets the link to copy and hand over.
- **Invite link for new users** (Add User, Password: **Send an invite link**, the default): no password is typed. The new user gets an email with a link (also shown to the admin to copy and send by chat or text), opens it, chooses their own password and logs in. The link works once, for 7 days; the account cannot be used until the password is set. The list shows "Invited: has not set a password yet" (or that the link expired), and the key button then sends a new invite instead of a reset. **Set a password now** still works as before. Invites sent and passwords set from them are in the Activity Logs.
- **Only the Super Admin gives roles.** Other users with the Users permissions can add users and edit names, emails and passwords, but the role field is locked for them, and Super Admin accounts are locked too (no edit, no deactivate). A Super Admin cannot remove the Super Admin role from their own account.
- Each user can be given their own start page after login (for example, a document clerk can land directly on Document Requests).
- **Zones per account** (Super Admin, when adding or editing a user): tick one or more zones the account handles. The account then only sees citizens, households, Barangay IDs, birthdays, document requests, health check-ups, holds and blotter cases (any party from its zones) in those zones; dashboards and exports count only those zones; zone pickers list only its zones and it can only add residents there. Opening a record from another zone by link answers "not found". No zones ticked = all zones; the Super Admin always sees all. Events, inventory and online self-registrations are not limited by zone. A non-Super Admin who adds a user gives the new account their own zones. Changes are written to the activity log.
- **Inactive accounts cannot log in**: the login page says the account is deactivated, and the attempt is recorded in Login History.
- The login page shows why a login failed (wrong email or password, locked for a few minutes, or account deactivated).
- **PIN login on a trusted device**: ticking **Keep me logged in** at login leads to "Choose a PIN for this device" (6 digits, typed twice; easy PINs like 111111 or 123456 are refused; can be skipped). Next time on that device the login page greets the user by name and asks only for the PIN, with **Use password instead** and **Forget this device**. A device is remembered for 30 days. 5 wrong PINs forget it (password needed); PIN tries are also limited per IP. Changing the password, deactivating the account or **Sign out everywhere** forgets all devices. The PIN only opens a session again on that device; it never replaces the password for changing the password or anything else. Only hashes are stored (PIN like a password, device token as SHA-256); expired devices are cleaned up every night. The old "Remember me" (signed in for years with no password) is gone.
- **My Profile → Devices**: each remembered device (browser and system, last used, remembered until) with **Remove**, and **Sign out everywhere** (asks for the password): logs the user out on every other computer and phone and removes all remembered devices.
- **Auto-lock when idle** (Settings → General → Auto-lock, default 5 minutes, 0 = off; applies to every account, kiosk accounts too): after that long with no mouse, keyboard, scroll or touch, the screen locks in every open tab. The page stays underneath, so unsaved work is kept. Unlock with the device PIN or the password, or log out; 5 wrong tries log out and forget the device. The server enforces it too: while locked it refuses every page and save (pages go to the lock screen), and a request after the idle time (e.g. a laptop waking up) locks first. The overlay only hides the page; the server refusing requests is the real protection. All limits are in `config/security.php`.
- **Login History** (Login History button on Settings → Users, needs the Login History permission): every successful login (including "Keep me logged in" and PIN logins), wrong password, wrong PIN, PIN set or device removed, screen locked / unlocked / wrong unlock / logged out by the lock, sign out everywhere, attempt with an unknown email, lockout, blocked inactive account and log-out, with the date and time, account, device (e.g. "Chrome on Android") and IP address. Today's totals at the top; filter by what happened, account, date range, or search by name, email or IP; click an IP to see everything from it. The Users list shows each user's last login.

**Roles:** everyone (own profile); Super Admin or anyone with the Users permissions (managing users).

**Status: Partially working**
- Switching a user to "inactive" stops new logins, but a user who is already logged in stays logged in until they log out.
- The **public sign-up page is open**: anyone who finds it can create an account. A new account has no role, so it can only see the activity dashboard and its own profile, but the page should be turned off for a government system.
- Password reset only works once the server's email sending is set up.
- Two-step login (one-time codes) is switched on in a configuration file but has no screens, so it is not available.

---

### 2. Home Dashboard (Activity)
**Features**
- Totals: citizens, households, new citizens today and this month.
- Open blotter cases and new cases this week.
- Pending document requests and documents issued today.
- Events this month and upcoming events.
- "Today's activity" feed of what staff did.
- Weekly activity chart (last 7 days), actions per module (last 30 days), and actions per staff member.

**Roles:** needs the **Activity Dashboard** permission (every existing role has it). Without it the menu hides Activity and, after logging in, the user lands on the first page their role may open.

**Status: Complete**

---

### 3. Citizen Records
**Features**
- Register residents with full details: name, birthday and birthplace, gender, civil status, address (zone, house number, street), contact details, occupation, year of stay, owner or renter (with the house owner's name for renters), photo (positioned in a square frame with a face guide: drag, zoom, rotate, center — the same tool is used on the ID and document request pages), emergency contact, and flags for voter, PWD, senior citizen and solo parent.
- **Full address preview** on Add / Edit Citizen (Address & Residency): updates while typing and reads like the profile, e.g. *Blk 4, Lot 12, Ph 2, KATAPATAN HOMES, Banay-Banay, Cabuyao City, Laguna* (barangay, municipality and province from Settings; a note shows when they are not set).
- **Name style**: names are saved with the first letter of each word in capitals (*Juan Dela Cruz*; roman numerals stay *III*; *Jr.* / *Sr.*), from every form, online registration, walk-ins and CSV import, so screens, exports and documents match. `php artisan citizens:format-names` tidies all stored names again (e.g. after importing straight into the database). The Barangay ID keeps its all-capitals style.
- Each citizen gets an automatic Citizen ID number (prefix and number of digits are set in Settings) and a unique QR code.
- **Register a minor** under a parent: the child automatically gets the parent's household and address.
- **Duplicate check** while adding, editing or registering a minor, across every record (archived citizens, walk-ins and other zones too):
  - Same first name, last name and birthday (ignoring capitals, extra spaces, dots and ñ/n) **cannot be saved**. The message names the existing record, and an archived match points to the Archive to restore it instead.
  - **Possible duplicates** are listed while typing: same birthday with a close name (a typo, "Ma." for "Maria", "Juan" for "Juan Carlos"), the same name with a different birthday, or a walk-in with the same name and birthday. Adding or registering a minor then needs the "This is a different person" tick. On Edit the list is shown for information only.
- **Settings → Citizen Fields**: choose which details are required on Add, Edit and Register Minor (middle name, suffix, citizenship, occupation, photo, year of stay, contact no., email, emergency contact fields) and whether contact no. or email must be unique across all records (the page shows how many are already shared). Name, birthday, birthplace, gender, civil status and zone are always required. An option makes the middle name part of the duplicate-person check. Changes are recorded in the Activity Log.
- **Additional fields** (Settings → Citizen Fields): add the barangay's own citizen fields: short text, long text, number, date, choice list or Yes / No, each optional or required, optionally on Register Minor, hidden (answers kept) or deleted (answers erased), and reordered. They show under Additional Information on Add, Edit and the profile, are validated on save and logged in the Activity Log. Each field's tag (e.g. `{{ blood_type }}`) is a placeholder on document templates (listed in the template editor) and on the Barangay ID designer. Not included in CSV import, online registration or update requests.
- Citizen list with live search (results update while typing), table view or card (grid) view, and filters for gender, civil status, zone, age range, voter, PWD, solo parent, senior, household role and tags. The list shows voters only by default. Applying filters closes the filter panel and shows a "Filtered by" row listing each active filter in plain words, each with an × to remove it, plus Clear all.
- Count cards above the list (All, Voters, Seniors, PWD, Solo parents, Minors, Re-verify due) — click one to show that group. Counts follow the other filters (zone, search, tags, household), not the group filters the cards set.
- Bulk actions on ticked citizens (kept across pages): add / remove a tag, export selected, set inactive. Each needs the matching permission (citizens.tag, citizens.export, citizens.archive).
- Saved filters: name and save the current filters, optionally shared with all staff; only the owner can delete one.
- Quick view side panel when a citizen's name is clicked (photo, contact, address, household, ID validity, recent activity).
- Columns button to hide table columns (remembered per user in that browser); phones get a card list instead of the table.
- Citizen profile page with a quick history of the person's documents, blotter cases and events.
- **Export PDF** on the profile: a checklist first asks which parts to include (photo, personal details, address, household, contact, emergency contact, additional fields, tags, notes; All / None; the choice is remembered per computer), then downloads an A4 PDF with the barangay letterhead and both logos. The name and citizen ID are always included. Anyone who can view citizens can export it; each export is written to the Activity Logs.
- **Month / Year of Stay — Since birth**: a tick box on Add and Edit Citizen. When ticked, the stay is the birth month and follows the birthday if it is corrected; the profile and PDF show "(since birth)". Register Minor always uses since birth.
- The profile's **Complete Address** ends with the barangay, municipality and province (from Settings), e.g. "310 Mabini St., PUROK 156, Barangay San Jose, Tagaytay City, Cavite".
- **Scan an ID on the Citizens page** (with a handheld scanner, anytime), **or click a citizen row or card and choose "All Transactions" in the action bar**, to open a pop-up with everything about that person: photo, Citizen ID number, voter/PWD/senior/solo parent badges, hold warning, household and ID validity, plus one timeline of their documents, blotter cases, events attended, raffle wins, items received or borrowed, schedule reservations, ID cards, holds and record changes. Tabs filter by type, each entry opens its record, and there are shortcuts to the full profile and to a new document request. Staff only see the sections their role allows.
- Shows clearly when a citizen's profile is locked or on hold.
- **Archive and restore**: move citizens out of the active list (for example, moved away or deceased) and bring them back later.
- **Hold**: block a citizen from being issued any documents until the hold is lifted. A reason is required and it is recorded.
- **Voter verification expires** after the Barangay ID validity (Settings → General Info). A voter counts as verified once they have a precinct number; after that period they show as "Expired — re-verify" on the profile, under the "Re-verify due" card and the Voter verification filter, and must be checked against the COMELEC master list before their next document (see Documents).
- **Tags**: colored labels (for example "4Ps", "Indigent", "Scholar") that can be attached to citizens and used as filters. A tag can **end** after a set number of days, weeks, months or years from tagging (e.g. Pregnant: 9 months), or **on a set date** that is the same for everyone (changing that date moves it for every citizen with the tag). Each citizen's tag then has an end date (filled in, changeable on Add / Edit Citizen and Manage Tags; bulk tagging uses the usual length). Ended tags stay visible: on the citizen page, the Citizens list (table, cards, side panels), Birthdays and the profile PDF the tag itself shows **Expired** when it has ended (faded) and **Renew soon** with an amber outline when it ends within 30 days; hovering over the tag shows the date. An ended tag stops counting everywhere (filters, discounts, ayuda, events, exports, ID) and opening the citizen asks to **Remove**, **Renew** (new end date) or **Skip for now**, which asks again on the next visit. Staff who can manage tags also get a pop-up on the Citizens page listing all citizens with an expired tag (click a name to fix it); **Skip for now** closes it until the Citizens page is opened or refreshed again, and it stops once every expired tag is renewed or removed. The Tags page shows per tag how many are ending within 30 days or already ended. Setting a tag back to Never clears all its end dates.
- **Export** the citizen list to **CSV (Excel)** or **PDF**, with a choice of columns. It follows the filters currently applied.
- **Import CSV** (Citizens → Import CSV): download a template, fill it in Excel or Google Sheets (one person per row), and upload it. Every row is checked first with the same rules as the Add Citizen form (Settings → Citizen Fields, zone block/lot rules, duplicate check), and a check page lists ready rows, rows that may already be recorded, and rows with problems by row number. Nothing is saved until Import is pressed; rows with problems are skipped. Household details and photos are not imported. Imported people are saved as Approved when the user can approve, otherwise as Pending. A file from Export can be imported too.
- Approval status field on each citizen. Some features (event check-in, bulk attendance) only include citizens marked as approved.

**Roles:** each action has its own permission: view, create (also Register Minor), edit, **approve** (set the approval status; without it a new record is saved as Pending and edits keep the current status), **tag** (assign tags), export, **import** (Import CSV; Super Admin only by default), archive (set inactive), restore, hold, and **demographics** (the dashboard). Viewer has view and demographics; Staff has everything except archive, restore and hold; Super Admin has all. The **Archive** page (archived citizens) is shown only to users with archive or restore. On the Roles page these sit in one **Citizens** box with rows for Records, Barangay IDs, Birthdays, Households and Tags.

**Status: Complete**

---

### 3a. Pets
**Features**
- **Pets page** (Citizen → Pets): pets of residents shown as photo cards with name, kind and breed, owner and anti-rabies status. Counts per kind at the top (click a kind to show only those), plus Active pets, Pet owners and Anti-rabies due. Search by pet name, breed, color or owner; filter by status (Active, Lost, Deceased) and by anti-rabies due.
- **Add / edit a pet**: pick the owner by searching citizens (or open Add pet from the citizen's profile so the owner is filled in), kind of pet (Dog, Cat, Bird, Chicken / Rooster, Rabbit, Fish, Other — or type a new kind, saved for next time), name, breed, color/markings, sex, birth date, spayed/neutered, last anti-rabies shot, status and notes. **Save & add another** keeps the same owner.
- **Pet photo**: upload or take a photo, positioned in the square frame (drag, zoom, rotate) before saving.
- **Anti-rabies**: shots count as yearly; a pet is shown as due one year after its last shot, or when no shot is recorded.
- **Pet page**: photo, all details, anti-rabies status, the owner (links to the citizen) and the owner's other pets. Remove asks to confirm and deletes the photo; setting the status to Deceased or Lost keeps the record.
- **Citizen profile**: a Pets card with the citizen's pets and an Add pet button.
- Adding, editing and removing pets is written to the Activity Logs. Zone-limited accounts only see pets of owners in their zones.

**Roles:** Pets view / create / edit / delete on the Roles page. At setup, roles that could view, add or edit citizens got the same for pets; delete went to roles that can archive citizens.

**Status: Complete**

---

### 4. Demographics
**Features**
- Population totals: male/female, age groups (children, youth, adults, seniors), PWD and solo parents.
- Voter vs non-voter breakdowns by age group and by zone.
- Number of households and families, average household size, and people not yet assigned to a household.
- Charts per zone and by civil status.

**Roles:** needs the Demographics permission (in the Citizens box on the Roles page).

**Status: Complete**

---

### 5. Households & Families
**Features**
- Create households with address (zone, block, lot, street, house number).
- **One household per address**: no two households (active or archived) may have the same address (zone + Blk / Lot / Phase-Street, House no. / Street, or complete address). Capitals and extra spaces are ignored. Households sharing an address must each have their own **Unit / Interior** (e.g. Unit 2F, Bahay sa likod). Checked on Households → New Household, Edit Address, and Head of Household on Add / Edit Citizen (which also has a Unit / Interior box). The message names the household already at that address.
- **House ownership**: each household is Owned or Rented; a rented house records the owner's name (required) and contact no. Asked on New Household and Edit Household, shown on the details and as a tag on the cards, included in the CSV export, logged on change. The list has an **Ownership** filter (All / Owned / Rented / Not set) and search also matches the house owner's name. Households made from the citizen form (Head of Household) take the citizen's Owner / Renter answer; a renter must give the owner's name. A citizen's **Owner Status** always follows their household: changing the household updates everyone in it, new family heads / members take it, and the citizen form shows it locked while the citizen is in (or joining) a household whose ownership is set.
- Add one or more families inside a household and add members to each family.
- **Citizen pickers open ready to pick**: New Household (household head), Add Family (family head) and Add Member list every citizen not yet in a household straight away, 8 per page with pages, with the count shown; typing narrows the list. Citizens already in a family are left out.
- Set or remove the household head, and remove members.
- **Relation to family head** (Households Add Member, Add / Edit Citizen household step, Register Minor) is a type-to-search box like Purpose: pick from the list, or type a relation that is not there (e.g. Live-in Partner) and click Add to save it for everyone. A relation already in the list, in any capitals, is picked instead of added again. Anyone who can add or edit citizens or households can add one; each addition is in the activity log.
- Household list with search and summary counts: cards fill the page, three per row on a computer (two on a tablet, one on a phone). Clicking one opens its details (families, members, actions) in a drawer that slides in from the right.
- **"Not in a household" card**: counts citizens not yet in any household; opens a list (search, zone, sort by newest registered / name / age, sort remembered per browser) where each person can start a new household as head, or be added to the household open on the right (as a family member or a new family head).
- Archive and restore households.
- **Delete an empty household** (Delete button on the household details, `households.delete`): only when no family head or member is left in it; its empty family records go with it. Households in Ayuda or BDRRM records cannot be deleted. Logged in the Activity Log.
- **Export** households to **CSV (Excel)**.
- **Family income classification (optional, off by default):** when switched on in Settings, staff with the *Family income* permission may record a family's monthly income, or just an estimated class if the amount is unknown. Families are grouped automatically from Poor to Rich (PIDS income clusters: income per family member compared with the poverty threshold set in Settings). Shown on family cards, in Demographics (counts, % poor and a breakdown by zone), as a filter on the citizen list, and in the citizen scan pop-up. Income is never required; families without it show as "Not assessed". Changes are logged without the amount.

**Roles:** view (all roles); add and edit (Staff, Super Admin); archive and restore (Super Admin).

**Status: Complete**

---

### 6. Barangay ID Cards
**Features**
- Generate a Barangay ID for a citizen, with a validity date (validity period is set in Settings).
- Print the ID card (front and back) with the citizen's photo, details and a scannable QR code.
- **ID photo while creating an ID**: on the Confirm Details step, **Take photo** (webcam or phone camera, front/back camera switch) or **Upload photo** (JPG/PNG); either way the photo opens in a square frame with a face guide to drag, zoom, rotate or center it before saving. Photos are resized in the browser before upload, saved as the citizen's profile photo (replacing the old one), and logged in Activity Logs. Shows a warning when the citizen has no photo yet.
- **Sign with pen** on the print page: the citizen signs in a pad on screen with a signature pad, pen tablet (pen pressure gives a natural line), touchscreen or mouse. Black or blue ink, thickness, undo and clear. The signature is saved as a clean transparent image trimmed to the ink and placed on the card, same as an uploaded signature.
- **Print setup** on the print page: *ID card printer* prints each side on its own CR80 card page (3.375 × 2.125 in, no margins); *Plain paper* prints at actual size on A4/Letter with cut lines. Front + back, front only or back only (for single-sided card printers). **Fine-tune fit** moves the card left/right and up/down in mm and adjusts the size in %, remembered on that computer.
- Upload or remove each citizen's signature for the card.
- **Captain e-signature** in the ID designer (Barangay list): prints the captain's signature uploaded in Settings, sized to the item's width.
- **ID Template Designer**: upload front and back backgrounds and arrange where each detail appears, with a live preview using a real citizen. Printing follows the saved design exactly.
- Advanced styling options in the designer are limited to the Super Admin.
- **Fonts**: paste Google Fonts links (the link, `<link>` code or `@import` line) in the designer's Fonts box, then pick a font per text item (Google fonts or standard ones such as Arial, Georgia, Times New Roman). Only fonts.googleapis.com links are kept. The printed ID loads the same fonts and waits for them before printing; the printing computer needs internet.
- Each item on the card (field, text, photo, QR, signature) can be given an **ID** and **Class** in the designer, so the Custom CSS can style that one item (e.g. `#full-name { … }`). Shows live in the designer and on the printed ID.
- **Sector fields**: PWD, Solo parent, Senior citizen (60+) and All sectors. Each prints its label only when it applies to the citizen, otherwise nothing.
- **Show only if**: any item can be limited to citizens who are PWD, a solo parent, a senior or a voter (e.g. a red "PWD" badge). It is hidden on everyone else's printed ID and marked with an amber tag in the designer.
- **Date format** (ID card designer): short month (Dec 08, 2026, the default) or whole month (December 08, 2026) for every date on the card: birthday, date issued, valid until and added date fields. Shown in the designer preview and used when printing. Each item with a date tag also has its own **Date format** in its settings (Same as card / short / whole month), e.g. date issued in whole month while the birthday stays short.
- **Active side** (ID card designer): a Front / Back switch above *Add to card* and an *Adding here* badge with a blue outline on the active side show where new items go; clicking a side or one of its items makes it active, and a new item is scrolled into view and flashes.
- **Civil status** can be placed on the ID card (Add to card → Personal; tag `{{civil_status}}`).

**Roles:** separate Barangay ID permissions: view, generate, print, signature (add or remove), and template (the ID Template designer). Buttons and the sidebar link only appear with the matching permission.

**Status: Complete.** Cards print one citizen at a time; there is no batch printing of many IDs at once.

---

### 7. Birthdays
**Features**
- **Month strip**: all 12 months with the number of celebrants in each (following the filters), quarter buttons (Q1–Q4) and previous / next arrows.
- **Day bar**: under the month strip, pick a single day of that month (e.g. April 20); each day shows its number of celebrants. The list, summary and export follow the chosen day, and previous / next then move one day at a time (Feb 29 included).
- **Summary**: celebrants in the period, today, the next 7 days, milestones, and male / female split.
- **Today** and **Next 7 days** cards (whatever month is selected): photo, the age each person turns, area, a call button, and "+N more" on busy days.
- **Milestones** are marked: turning 18 (can register to vote), 60 (senior citizen) and 80, 85, 90, 95, 100 (Centenarians Act cash gift).
- The list is **grouped by day** (today's group highlighted) and shows **Turns N** with the birth year; names open the citizen profile. It loads 50 at a time with page numbers, and phones get a card view. A column picker (remembered per browser) adds gender, civil status, email, occupation, voter / precinct and emergency contact.
- Filter by voters (voters only by default), PWD, senior citizens, solo parents and tags. Filters apply as soon as they change and show as removable chips.
- **Export** to **CSV (Excel)** or **PDF**, with optional extra columns. The export follows the filters.

**Roles:** separate Birthdays permissions: view and export.

**Status: Complete**

---

### 8. Blotter (Incident Records)
**Features**
- Record incidents: case number, date filed, incident date and time, type, location, narrative, witnesses, attending officer and photos (several at a time).
- **Multiple complainants and respondents** per case, either picked from the citizen records or typed in for non-residents. Parties can be added or changed later.
- Case status: Pending, Ongoing, Scheduled, Settled, Referred, Dismissed or Closed, with settled date and "referred to".
- **Case actions**: hearings, summons, mediation, conciliation, investigation and others, each with schedule, venue, who conducted it, attendance of both sides, notes, photos and outcome. Changes to an action are kept as a version history.
- **Print** the blotter report on the barangay's official paper (letterhead chosen in Settings).
- **Hold a party from the case**: a complainant or respondent linked to a citizen record can be put on hold (or the hold lifted) right on the case page, blocking them from being issued documents. The reason is filled in with the case number and can be edited. The hold shows on the case and in the citizen's Hold History with a link back to the case, and both histories record it.
- Search and filter the case list. **Print / PDF and Export CSV** of the list as filtered: case no., dates, type, location, complainants, respondents, status (settled date, referred to), days open or to settle, number of actions and the last one, attending officer, narrative and remarks.
- **Reports** (Blotter → Reports): this month, last month, this quarter, this year or custom dates filed, with zone (where a party lives) and type filters. Shows cases filed, still open, settled, referred, dismissed, closed, settlement rate and average days to settle; by status; by type; per zone (a case with parties from two zones counts in both, cases with only non-residents are listed apart); **open cases waiting** (all open cases by days since filing: 15 or less, 16 to 30, 31 to 60, more than 60); hearings and other actions by outcome; **people named in more than one case**; per month. Print / PDF (Prepared by / Noted by the Punong Barangay) or Export CSV. Printing and exporting are recorded in the Activity Logs.

**Roles:** view and print a case (all roles); **reports** — the Reports page, its print and CSV, and the list Print / PDF and Export CSV (all roles; can be taken away per role); add and edit, including status and actions/hearings (Staff, Super Admin); delete (Super Admin); placing or lifting a hold needs the citizens *hold* permission (Super Admin by default).

**Status: Complete**

---

### 9. Ordinances & Resolutions
**Features**
- Record the **ordinances and resolutions** passed by the Sangguniang Barangay: number, series year, title, summary, category (Peace & Order, Revenue, Environment and others), authors, co-authors and sponsors.
- The next number is suggested for each type and year, for example 2026-004. The same number can't be used twice for the same type.
- **Legislative steps**: an ordinance goes from Draft through first, second and third reading, then Approved, then In force. A resolution goes from Draft to Adopted to In force. Each step is saved on a **timeline** with its date, remarks and the user who recorded it. Votes (yes, no, abstain) can be entered on final passage.
- **Veto**: an ordinance on third reading can be marked Vetoed.
- **Amends and repeals**: a measure can amend or repeal earlier ones. A repealed measure changes to Repealed only once the new one is approved, and both pages link to each other. If the link is removed or the new measure is deleted, the old one is in force again.
- Posting dates and notes can be added to the timeline.
- **Signed copy**: upload a PDF or photo, view it on the page, or download it. The file is kept private, so only signed-in users who can view ordinances can open it.
- Ordinances and Resolutions tabs, search (by number, title or author), filters by status, year and category, and counts of ordinances, resolutions, measures in force and pending readings.
- **Activity log**: recording, editing (each changed field shown from old to new, including status, dates, votes, authors, amends/repeals and the signed copy), moving to the next step or veto, adding or removing timeline entries, and deleting are all logged. Each ordinance page has a **Change history** card (for users who can see the Activity Logs) with a link to its full history, and Activity Logs has an **Ordinances & Resolutions** filter.

**Roles:** view (all roles); add and edit (Staff, Super Admin); move the steps along, veto and add timeline entries (**Approve** permission, Super Admin); delete (Super Admin). Users without Approve always save new measures as Draft and can't change the status.

**Status: Complete**

---

### 10. Health Check-ups
**Features**
- Record a **check-up** for a citizen (libreng check-up or walk-in consultation). Find the citizen by name or contact number, or scan their Barangay ID. People not in the citizen records can be recorded as **walk-ins** with name, age and sex.
- **Type of check-up** (required): pick from the saved list (General consultation, Blood pressure check, Blood sugar check, Prenatal check-up, Child check-up, Immunization, Senior citizen check-up, Follow-up visit) or type a new type, which is saved for next time (an existing name in any letter case is reused). Shown on the check-up, the printed record and the list.
- **Filter the list** by type of check-up and by date: All dates, Today, 1 week, 1 month, or Custom (From–To), together with search and the High BP / Fever / High sugar / Follow-up filters.
- **Vital signs**: blood pressure, temperature, pulse, respiratory rate, oxygen saturation, blood sugar (fasting or random), weight and height, with **BMI calculated automatically**. Each reading gets a flag as you type, for example *High (stage 2)*, *Fever* or *Overweight*. The flags follow common adult screening guides and are not a diagnosis.
- **Consultation notes**: complaint, findings, advice or treatment, where the patient was referred, and a follow-up date.
- **Medicines from Inventory**: only items in a category marked **Use for medicine** (Inventory → Categories) can be picked. Pick items in stock and enter the quantity and how to take them. Stock is deducted when you save. For a citizen this also creates a released Inventory release, so it appears under Inventory → Releases and in the citizen's history. If there isn't enough stock, nothing is saved. Medicines can't be changed after saving; to fix a mistake, use a stock adjustment in Inventory.
- **Prescription (reseta)** for medicines not available at the station: write each medicine (generic name, strength, form — suggestions come from Inventory medicine items and earlier resetas), the quantity (e.g. #21) and how to take it (Sig). Saved with the check-up and can be changed later; nothing comes out of stock. The prescriber is **Attended by**, with optional PRC licence and PTR numbers (remembered from the staff member's last reseta). Anyone who can add or edit check-ups can write one (no Dispense permission needed).
- **Print reseta**: a prescription slip with the barangay header, patient name, age, sex, address and date, ℞ with the numbered medicines and Sig, follow-up date, and the signature line with licence and PTR numbers. Paper size: half letter (default), A5, letter or A4, remembered on that computer.
- **Save & next patient** button for busy check-up days.
- **Print** a check-up record: patient details, vital signs with their flags, consultation notes, medicines given, and signature lines for the health worker and the patient. It prints on the paper chosen in Settings → Print Paper (or the plain barangay header).
- **Check-up page**: the readings with their flags, the medicines given, and the patient's other check-ups so changes in BP, weight and so on can be compared.
- List with counts for today, this month, high BP this month and follow-ups in the next 7 days (click a count to filter). You can search, filter by date, or show only high BP, fever, high blood sugar or upcoming follow-ups.
- **Print / PDF and Export CSV** on the check-up list, using the filters on screen (search, type, date, flag): one line per check-up with date, patient, age / sex, zone, type, BP, temperature, blood sugar and BMI with their readings, complaint and findings, medicines, follow-up and referral. The CSV also has pulse, respiratory rate, oxygen, weight, height, advice, prescription and attended by. Use "Save as PDF" in the print window for a PDF.
- **Reports** (Health → Reports): this month, last month, this quarter, this year or custom dates, with zone and type of check-up filters. Shows check-ups, patients (each counted once), residents and walk-ins, medicines given and referrals; patients by sex and age (0 to 4, 5 to 17, 18 to 59, 60+); type of check-up; per zone with high BP, fever and high sugar; readings that need attention (high BP, elevated BP, fever, high / above normal / low blood sugar, low oxygen, underweight, overweight, obese); medicines given (quantity and patients); per month; seniors, children and follow-ups. Print / PDF with Prepared by / Noted by, or Export CSV. Printing and exporting are recorded in the Activity Logs.
- Citizen profile: a **Health** tab with all their check-ups and a "New check-up" button. Check-ups also appear in **All Transactions** on the Citizens page.
- Every change is recorded in the Activity Logs.

**Roles:** health records are private, so the **Viewer role cannot see them**. View, add and edit: Staff and Super Admin. **Reports** (the Reports page, its print and CSV, and the list Print / PDF and Export CSV): Staff and Super Admin. **Dispense** (give medicines from stock): Super Admin. Delete: Super Admin. Deleting a check-up does not put the medicines back in stock.

**Status: Complete**

---

### 10b. Ayuda (Aid Distribution)
**Features**
- **Ayuda** is created with a 4-step wizard (What's given → Who receives → Who qualifies → Review): name, distribution date, notes, and what each recipient gets: **cash** (amount), **goods from Inventory**, or both. Given **per citizen, per family or per household**.
- **Goods** must be registered in Inventory → Items first; each line is an item plus the quantity per recipient. Stock is deducted on each claim (logged in the item's history as a release) and returned when a claim is undone. A claim is refused when an item doesn't have enough stock ("Out of stock" on the release screen). The review step and the ayuda page compare stock needed vs in stock. What is given can't be changed once anyone has claimed.
- **Who can claim** (per family / household): **only the head**, or **any member for the head**. Each family / household can claim once either way; who actually received it is recorded.
- **Rules (who qualifies)**: **Senior citizen (60+), PWD, Solo parent, Registered voter** and any **tags**, matching **any** or **all** of the ticked ones; then limited to chosen **zones**, an **age range** and/or **sex**. Nothing ticked = all residents. Only active residents count. Per family / household: qualifies when any member qualifies; the zone is the household's zone; people not in a family / household can't be listed. A **live count per zone** shows while setting the rules.
- **Recipient list**: made from the rules when the ayuda is saved, showing why each qualifies (e.g. "Maria Cruz (Senior)"). **Update list** adds new qualifiers and removes unclaimed people who no longer qualify; claimed and hand-added entries stay. **Add by hand** (their whole family / household for a group ayuda) and remove unclaimed entries. Clear the unclaimed list while in Draft.
- **Status**: Draft → **Distributing** → Closed (can reopen). Claims only while Distributing. The unit (citizen / family / household) can't change once a list exists.
- **Release screen**: scan the Barangay ID or type a name. Each person shows **Can claim**, **Already claimed** (when and by whom), **Not on the list**, or **Head only**, with a beep on scan. Release with one click or Enter. Two staff can't release the same entry twice. Undo a claim to fix a mistake.
- **Report**: on the list, claimed, not yet, cash released; **per-zone** table (click to filter); recipient list with zone, claimed / not yet and name filters.
- **Print**: list grouped by zone with a signature column (all or one zone; everyone, claimed or not yet claimed).
- **Claim stubs**: every list entry has a unique code (e.g. AY-7K3M9QXT). "Print claim stubs" prints QR stubs, 8 per page, for those not yet claimed (all or one zone), or reprints one person's stub from the list. Scanning or typing the stub code on the release screen releases that entry, whoever brings it (the head-only rule doesn't apply to stubs). Used stubs, stubs from another ayuda and unknown codes are refused. Claims made with a stub are marked on the list and in the CSV. Printing stubs needs ayuda.edit and is in the Activity Logs.
- **Dashboard** (Ayuda → Dashboard), filtered by year, one ayuda and zone: stat cards (ayuda, on the lists, claimed %, not yet, cash released), per ayuda and per zone tables with a claimed vs not yet chart, goods from Inventory (given, still needed, in stock), claims per month (per day for one ayuda), why people qualified, and the top 10 receivers.
- **Reports**: printable summary report (same filters, with Prepared by / Noted by) and a CSV of every recipient (all, claimed only or not yet claimed).
- Citizen profile: **Ayuda** tab (given to the person or their family / household), also in All Transactions. Changes are in the Activity Logs (module "Ayuda"). Zone-limited accounts only see recipients in their zones.

**Roles:** View: everyone. Add, edit and **Release** (scan and mark claimed): Staff and Super Admin. Delete: Super Admin (only an ayuda without claims).

**Status: Complete**

---

### 10c. BDRRM (Disasters & Evacuation)
**Features**
- **Evacuation centers** (BDRRM → Evacuation centers): name, zone, address / landmark, capacity (persons), contact person and number. A center used in an incident is hidden instead of deleted.
- **Incidents** (BDRRM → Incidents): name, type (Typhoon, Flood, Fire, Earthquake, Landslide, Other), alert level, start / end, notes, **affected zones** (none = all) and the **centers that are open**. Status **Active** → **Closed** (can reopen). Closing checks out everyone still inside as "Back home". A center with people inside stays open when the incident is edited.
- **Check-in screen**: choose the center (remembered on that device), scan a Barangay ID or type a name. The **whole household** shows, grouped by family, with each member's photo, age, sex, priority flags (Senior, PWD, Solo parent, Infant / Under 5) and where they are now. The scanned person is ticked as here; **Everyone is here** ticks all. For the others pick: Safe with relatives / elsewhere, Stayed home, Back home, Injured / in hospital, Missing, Deceased, or leave not recorded. Pregnant / lactating can be ticked for women 10 to 55. Checking in someone who is inside another center transfers them. Save (or Enter); the card then shows "x of y in a center · x of y accounted for". A household / family / person is accounted for when every member has a status other than Missing.
- **Center stat bar** on the check-in screen: households, families, persons, seniors, PWD, children 0 to 17, under 5, pregnant, breastfeeding and solo parents inside that center now, plus male / female, infants and non-residents. Updates after each save.
- **Non-residents**: name, age, sex, where they came from and the family / group they came with (same group name = one family in the counts).
- **Incident dashboard**: inside now, served so far and safe elsewhere (each in persons, households and families), missing (plus injured, deceased), households accounted for; per center inside (persons, households, families), seniors, PWD and children 0 to 17 (persons and households), capacity (bar turns amber at 80%, red when full), served, links to check-in and the list; **inside by group** with persons and households (households with at least one such member): infants under 1, children 1 to 4, children 5 to 17 (and children total), adults 18 to 59, seniors 60+, PWD, solo parents, pregnant, lactating, plus male / female and non-residents; households per zone (all accounted, partly, not yet, households in a center, persons inside) and a list of **households with members not yet accounted for** (names shown, "Update" opens that household on the check-in screen); missing, injured and deceased list.
- **Evacuee list**: filter by status (inside, not inside, each status, everyone), center, zone, resident / non-resident and name. Tick people to **check out (back home)**, **transfer** to another center, mark another status, or remove a record made by mistake. **Print masterlist** (same filters) grouped by family, with totals (households, families, persons, male, female) and a persons / households per group summary and Prepared by / Noted by.
- Every save, move and print is in the Activity Logs (module "bdrrm"). Zone-limited accounts only find citizens in their zones and only see evacuees from their zones (non-residents count under the center's zone).
- Not yet: creating a relief ayuda from an incident's evacuees, center supplies from Inventory, a DROMIC-format report and a pre-emptive evacuation list (planned phases 2 and 3).

**Roles:** View: everyone. **Check-in** (check in / out, transfer, non-residents): Staff and Super Admin. **Manage** (incidents, centers, close / reopen, delete a closed incident): Super Admin.

**Status: Phase 1 complete**

---

### 10a. Education Assistance
**Features**
- **Programs** (scholarships / educational assistance): name, school year and term, **amount per release**, **number of slots** (or no limit), the **levels covered** (Elementary, Junior High, Senior High, College, Vocational / TESDA), a description, and a status: **Open** (accepting students), **Closed** (no new students) or **Finished**. A program with students can't be deleted; set it to Finished instead.
- **Requirements checklist** per program (Certificate of Enrollment, grades, Certificate of Indigency, ID…), each marked required or optional, in any order. A new program starts with a suggested list.
- **Beneficiaries**: pick the student from the citizen records (name, contact no. or scan the Barangay ID); their zone comes from their citizen record. Enter level, grade/year, school name, school address and **where the school is: within the province (named from Settings), Metro Manila, or another area**, course/strand, general average, parent/guardian and remarks. Schools typed before are suggested and fill in their address and location. One record per student per program; only the program's levels are allowed.
- **Checklist on the record**: tick items as they are submitted, on the beneficiary page or on Edit. Each tick is saved at once (with the date and who ticked it) and shows a "Saved" message; every item submitted or removed is written to the Activity Logs with the student and program. When adding a student, the ticked items are saved with Save and listed in the log. Lists show "3 / 5 · incomplete" or "complete".
- **Statuses**: For review → **Approved / Waitlisted / Not approved** → **Released**; **Cancelled** at any time. Approving needs every required item and a free slot (approved and released students take a slot). Not approved and Cancelled need a reason. Who decided and when is shown.
- **Releases**: record the amount (defaults to the program amount), date, who received it (the student unless typed) and voucher no. On the program page, tick approved students and **mark them released at once**. Removing the only release puts the student back to Approved.
- **Print**: acknowledgment sheet for a program (approved and released students, amount, signature column, all or one zone) and a masterlist of beneficiaries using the list's filters.
- **Dashboard**: beneficiaries, for review, approved, released and amount released; a **per-zone table** (students, each status, school location, amount — click to open the list); charts per zone, by school location, by level, by status and releases per month; top schools. Filter by program, school year and zone.
- Citizen profile: **Education** tab, also in All Transactions and the Activity tab. Every change is recorded in the Activity Logs. Zone-limited accounts only see students living in their zones.

**Roles:** View: Super Admin, Staff and Viewer. Add and edit (programs and beneficiaries): Staff and Super Admin. **Approve** (approve, waitlist, decline, cancel) and **Release** (record releases): Super Admin. Delete: Super Admin.

**Status: Complete**

---

### 10d. Attendance (Time In / Time Out at the kiosk)
**Features**
- **Attendances** (Operations → Attendance): create one per purpose, e.g. "Employee Attendance" or "Tanod Duty". Each has a name and description, **who can time in** (citizen tags: has any / has all of them; groups: PWD, solo parent, voter, senior 60+; an age range; a person must meet every condition set, and at least one must be set), and **dates**: a start date and an end date ("until"), or no end date. Live "citizens included now" count. Status: Open, Starts soon, Ended or Inactive (switched off). An attendance with time logs can't be deleted, only switched off or given an end date. The list shows who is included, the dates, how many are included, people today and timed in now.
- **Kiosk**: hidden until turned on in **Settings → Kiosks → Show "Time In / Time Out"** (off by default; while off, scans are refused and the Attendance pages show a reminder). Once on, the menu shows **Time In / Time Out** while any attendance is open today, with the open attendance names on the card; the scan screen shows "Time In / Time Out for" the attendance name(s) and the time now, and the result shows the attendance name as its title. Scan the Barangay ID: the first scan is Time In, the next is Time Out (times come from the server, and each scan saves which kiosk account recorded it). The result shows the person's profile picture (or first letter) with a green Time In, purple Time Out or blue "already" badge, then the attendance, Time In, Time Out, the hours this time and today's total, then returns to the scanner for the next person. In more than one open attendance → the person picks which. A scan within 2 minutes of the last one is ignored ("Already timed in at 8:00 AM"). Refused with the reason: not included, the attendance hasn't started ("starts on …") or has ended ("ended on …"), an expired Barangay ID (latest card's valid-until date passed), an ID that isn't found. Conditions and dates are checked again at every scan; a tag past its end date doesn't count. Time Out always goes to the open session, even after the attendance ends.
- **No time out**: a session open 16 hours closes as "No time out" with 0 hours (hourly, and before every scan and page load). No schedule, late or undertime: only the times and the hours worked.
- **Attendance page** (open one from the list): who is included and the dates, cards for timed in now, people, sessions, total hours and no time out, and two tabs: **Time logs** (date, name, Time In / Time Out with the kiosk, hours, status: Timed in, Complete, No time out, Voided) and **Hours per person** (days, sessions, total hours, no time out, with a total). Filter by Today, Yesterday, This / Last week, This / Last month, **Whole attendance** (start date to end date or today) or a custom range, and by name (and status on Time logs).
- **Print and CSV** (attendance.reports), from the attendance page using its current filter: Print summary, Print with time logs (letterhead, prepared by / noted by), CSV (hours per person and every time log).
- **Duty hours** (optional, on the attendance form): duty start, grace minutes, duty end and duty days (default 8:00 AM – 5:00 PM, Mon–Fri, 15 min grace). Worked out from the time logs, so fixes and schedule changes always show: **Late** = first Time In of a duty day after start + grace, minutes counted from the start; a second Time In the same day is never late. **Undertime** = the day's last Time Out before the duty end (a lunch Time Out doesn't count when the person comes back). **Absent** = a duty day with no Time In, for people included now, from the attendance's start date (today counts once the duty end has passed). Shown as Late / Undertime / Absent cards (click to see who), "Late 16m" / "Undertime 30m" badges and Late / Undertime status filters on the time logs, late / undertime / absent columns per person (sort: most late / most absent / most undertime; people who never timed in are listed too), and on Print and CSV. The kiosk shows "Late by 16m · Duty starts 8:00 AM" on Time In, or "Leaving 30m before duty ends" on Time Out.
- **Fix or void** (attendance.edit): correct Time In / Time Out (not in the future, Out after In, under 24 hours) or void a log, always with a reason. The first recorded times are kept and shown as "Edited"; clicking it (or a void reason) opens the **time log history** pop-up: first recorded vs current times, then every fix and void in order with who, when, the times before → after and the reason (read from the Activity Logs, so anyone who can view the attendance can see it). Voided logs stay on record but don't count. Every fix and void is in the Activity Logs. Only a Super Admin can change their own time log (a user whose email or full name matches the citizen); the Activity Logs then say "Edited their own time log" / "Voided their own time log". Other roles see "Your own record" and must ask someone else.
- Citizen profile: **Attendance** tab (logs per attendance and this month's hours), also in the ID-scan history pop-up on the Citizens page and the Activity tab. Every Time In and Time Out is in the Activity Logs with the kiosk name. Zone-limited accounts only see people living in their zones.

**Roles:** View attendances and time logs: Super Admin, Staff and Viewer. Print and CSV: Super Admin and Staff. Create and edit attendances, fix or void time logs: Super Admin. The kiosk account needs only its kiosk permission.

**Status: Complete.** Note: users are not linked to citizen records, so "own attendance" is recognised by matching email or full name.

---

### 11. Documents & Certificates
**Features**
- **Document types** (for example Clearance, Indigency, Residency): name, short code, number prefix, color, fee or free, whether approval is needed, extra fields to fill in, and common purposes. Types can be switched on or off. A sample gallery helps set up new types.
- **Purposes** page (Document Types → Purposes button; not in the side menu): add, rename, hide or delete the purposes offered on New Request and the kiosk. The list is sorted **A–Z** by default, or switch to **Manual** and drag rows into any order (saved as soon as a row is dropped; Manual starts from the A–Z order). Shows how many requests used each one. Deleting a purpose already used asks for another purpose, and its past requests are moved to it (like deleting a tag); it can also just be hidden; renaming can also fix the same name on past requests.
- **Document text** with fill-in placeholders: the citizen's name, age, birthday, address, photo and QR code; the barangay name, city, province, captain's name and signature; and the document number, purpose, remarks and official receipt (OR) number. Staff can be allowed to adjust the wording per request.
- **Paper templates** (letterhead backgrounds): paper size, orientation and margins, with saved versions so an older design can be brought back. Each document type picks a template and either **Latest** (always the template's current version, switching automatically when a new version is saved) or a pinned version that stays fixed.
- **Requests**: pick a citizen and a document type, preview it, then save. Citizens on hold are blocked.
- **Voter re-verification**: when a voter whose verification expired is picked on New Request, staff check the COMELEC master list before the request can go on: re-type the precinct number ("Still a voter", verified for another period), or "Not on the list" then "Still lives here" (voter flag and precinct removed, request continues) or "Moved out" (archived; needs citizens.archive). Every check is in the Activity Log. The kiosk does not offer documents to an expired voter and sends them to the counter.
- **Walk-ins** (people who are not registered residents): a Walk-in button on the request page saves a minimal record (name, birthday, optional contact and ID presented, with Data Privacy consent) and gives them a reference number (e.g. WI-00125). They are not counted as residents anywhere else. The system reads each document's wording and asks only for the personal details that document prints (e.g. Clearance: birthplace, gender, civil status, address, resident since). Details are kept, so a return visit only asks for what is still missing. Duplicate walk-ins and registered residents are detected. Each document type can allow or refuse walk-ins. A walk-in request must name a **"Care of"** resident (registered, active, not on hold) who vouches for them; it shows on the review and request page, and templates can print it with `{{ care_of }}` / `{{ care_of_address }}`.
- **Missing-details warning**: when a registered citizen's record lacks something the chosen document prints (e.g. no address), staff are warned before issuing, with a link to update the profile.
- **Scan the Barangay ID to start a request**: scan the QR code on the citizen's ID with a handheld scanner at any time on the page, with no need to click the search box first, even while typing in another field. The citizen is selected instantly, with no need to type or pick from a list. Staff can also search by name, contact number or email, or choose from recently added citizens.
- Request steps: approve, reject, release and print, with a count of how many times each document was printed.
- **Payments**: fee, amount paid, OR number, and clear status (free, unpaid, paid, short).
- **Fee that is not fixed** (document type, Fee Settings): staff type the amount on each New Request (filled with the usual fee). Kiosk requests use the usual fee; **Change fee** on the request page (before release, documents.edit) sets the real amount, and the change is logged.
- **Template Samples** button next to Print Preview (new / edit document type) opens Samples in a new tab, so the unsaved form stays open.
- **Signatures** button in the template editor toolbar: inserts a signature block (left and right; left and right with one centered below; centered; right only). Each signer: label, signing space, bold underlined name, position, all centered. Captain blocks use {{ captain }}, {{ captain_signature [150] }} and {{ captain_position }} (from Settings). Everything stays editable. **Samples → Snippets** also has borderless *Signatures over line* blocks to copy: 2 columns, and 2 columns + one centered below (signature space, line, bold name, position).
- **Discounts** (document type, Fee Settings): percent off for PWD, senior citizens (60+), solo parents or any citizen tag; 100% = free. Applied automatically on New Request and the kiosk (biggest one wins). The request keeps the original fee and the discount (shown on the review step and request page). A request that is free after discount needs no OR number and is auto-issued when the type needs no approval.
- **Void** a released document: a reason is required and the record is kept.
- **Fee Summary** on the Requests page: possible income by document type (collected, awaiting release, short) for the current filters, with a printable report.
- Request list with search, date range presets (Today is the default) and an advanced filter. Summary cards follow the filter.
- **Documents dashboard** with daily numbers and totals, color-coded by document type.

**Roles:** view (all roles); create and edit (Staff, Super Admin); fees — the Fee Summary and fees-collected figures (Staff, Super Admin; not Viewer); delete and void (Super Admin, or a custom role with those permissions). Each document type can also be limited to selected roles.

**Status: Complete.** Note: only voiding is written to the activity log. Creating, approving and releasing are not, although each request does store who created and approved it.

---

### 12. Events & Attendance
**Features**
- Create events with title, description, category, venue, date, start and end time, and cover photo. Events close automatically after the end time and can also be opened or closed by hand.
- **Who can attend**: open to all areas, or limited to selected zones/addresses (several can be picked). Optional **extra rules** on top: an age range (with quick picks such as Senior 60+, Adults 18+, Youth 15–30), men or women only, groups (senior citizen, PWD, solo parent, registered voter; "any of" or "all of" them), and citizen tags (any of the chosen tags). Ages are counted on the event date. The rules are enforced everywhere: QR and manual check-in refuse ineligible people with the reason (e.g. "this event is only for Senior or PWD"), the check-in search and bulk add list only eligible citizens, and the raffle draws only from eligible attendees. The event page shows the rules (e.g. "For: Age 60+ · Senior or PWD").
- **Check-in** by QR code or by searching the citizen's name. With a handheld or USB QR scanner, staff can scan the citizen's ID at any time on the event page, with no need to click the QR box first. Each scan shows a ✓ or ✗ message, and the attendance list updates straight away. Codes can also be typed in by hand.
- **Bulk attendance**: add many citizens at once using filters (zone, gender, age, voters, seniors, PWD, solo parents, birthday this month), with a preview before adding.
- Live attendance list, with removal of entries added by mistake.
- Summary numbers on the events list.

**Roles:** view (all roles); create and edit, including check-in (Staff, Super Admin); delete (Super Admin).

**Status: Complete.** Note: the attendance list cannot be exported or printed. Check-in by phone camera is not available.

---

### 13. Raffle / Lucky Draw (part of Events)
**Features**
- Turn on a raffle for any event; everyone checked in is in the draw.
- **One draw screen inside the system**: staff open it with **Open Raffle** on the event page. It needs a login and the edit-events permission. There is no PIN, shareable link or live second screen. To show the draw on a projector, open it on the laptop connected to the projector.
- Animated card carousel with a progress bar; nine cards on wide screens.
- **Presence check**: after each draw, staff confirm the person is present, or mark them not present and the system draws again.
- **Several winners in one draw** (up to 50). Absent people are removed before confirming, and all winners are saved together.
- **Grand prize mode**: gold theme, slower spin and a bigger celebration, one winner.
- **Area filter**: draw only from selected zones.
- Optional prize label per draw; winners cannot win twice unless allowed in the event settings.
- **Undo** a confirmed winner, with a required reason. Not allowed once the prize has been claimed.
- Cheerful sound effects with a mute button.
- **Winners page**: edit prizes one by one or many at once, mark prizes as claimed (records when and by whom), and **export** the winners list to **CSV (Excel)** or **PDF**.

**Roles:** view the winners list (all roles); open the draw screen, run draws and manage winners (Staff, Super Admin, or any role with the edit-events permission).

**Status: Complete.**

---

### 14. Inventory
**Features**
- **Categories** with icon and color. **Use for medicine** marks a category whose items can be given as medicine at a Health check-up.
- **Items**: name, code (SKU), photo, unit, description, stock count, low-stock warning level, whether releasing needs approval, and whether it can be rented. Items running low are flagged.
- **Stock in** (deliveries) with history, and **stock adjustments** for corrections.
- **Releases** (giving items to a citizen, for example relief goods): multiple items per release, purpose, approve or reject, mark as released, and **print a release slip** on the barangay's official paper.
- **Rentals / borrowing** (chairs, tents, equipment): borrow and due dates, rental fee and deposit, payment and deposit refund, release, return (including partial returns), condition when lent and when returned, and cancellation.
- **Schedule (reservation calendar)** for items such as the ambulance, the covered court or a service vehicle. An item ticked "Can be scheduled" appears on a month, week and list calendar, with each item in its own color (chosen on the item from swatches or a custom color, or automatic) and a filter by item. Each item also has **buffer days** (default 3, can be 0): days kept free after every reservation for return, cleaning or checking. The buffer is enforced when booking and shown as striped days on the calendar, and the reservation details show when the item is free again. Staff click a date (or drag across days or hours) to reserve it. A reservation records the item, quantity, start and end date and time, who it is for (a registered citizen, found by search or by scanning their ID, or a typed name), contact number, purpose, destination and notes. The form checks availability live and lists any bookings that clash. Double booking is blocked: overlapping reservations can never exceed the item's stock, and past dates cannot be booked. Reservations can be edited, marked completed, or cancelled with a reason, and these schedule actions are written to the activity log.

**Roles:** permissions are set separately for each area, so a role can, for example, book the ambulance without touching stock:
- **Items**: view, create, edit (details, picture), stock (stock-in and adjustments), delete (only items never used in a release, rental or reservation).
- **Categories**: view, create, edit, delete (only empty categories).
- **Releases**: view, create, approve (approve, reject, mark as released).
- **Rentals**: view, create, edit (release, return, payment, cancel).
- **Schedule**: view, create (book), edit (change, complete, cancel).

The sidebar, buttons and the citizen activity pop-up only show what the role allows. Viewer and Staff can view all five areas; Super Admin has everything.

**Status: Complete.** Note: inventory changes are not written to the activity log.

---

### 15. Settings
**Features**
- **General info**: barangay name, address, municipality, province, contact number, email, barangay and municipal logos, captain's name, position and signature.
- **Citizen ID format**: number prefix and number of digits, and how long Barangay IDs stay valid.
- **Print Paper** (its own page in Settings): choose the paper template from Documents → Paper Templates, and either follow its latest version or pin one, for each printout: Blotter Report, Inventory Release Slip, Document Fee Summary and Health Check-up Record. "None" uses the plain barangay header. Changes are written to the activity log.
- **Backups** (Super Admin only): every Friday at 2:00 AM the database and all uploads are saved in one AES-256 password-protected ZIP, kept on the server and copied to Google Drive in a folder named after the barangay (drive.file access only), only the newest 4 backups kept in both places. Shows last good backup, server timer status, Back up now, Download and Drive links; emails every Super Admin when a backup fails. Restore is done by IT on the server.
- **Citizen Fields**: which citizen details are required or must be unique, whether the duplicate check uses the middle name, and the barangay's own additional fields (see Citizen Records).
- **Zones & Addresses**: add, edit and switch off zones or subdivisions. Drag zones into any order (an **A–Z** button puts them back in name order, with PUROK 2 before PUROK 10); every zone list in the system (citizen forms, filters, reports, kiosk, registration links, user zones) follows that order. New zones go to the end. For a subdivision, each of **Block, Lot and Phase** can be required or not, and take **numbers only** (the default) or **letters and numbers** (Blk 4A, Lot 12-B, Phase 2B). In addresses, a part starting with a number gets its label (**Blk 4A, Lot 12-B, Ph 2B**); one starting with a letter is shown **as typed, with no label** (a street or building, e.g. Sampaguita St., Bldg A), up to 100 characters, and is not changed to capitals. The form shows a sample of how the address will look, and the zone list shows which parts take letters. Every address form (Add / Edit Citizen, Households, online registration, kiosk, import and review of registrations) follows the zone: number keypad and digits only for numbers-only parts, letters kept as typed for parts that take letters.
- **Kiosks** (Super Admin): kiosk accounts, documents offered, start screen pictures, a **Start screen look** (the welcome line in the panel at the bottom of the start screen, which shows the city / municipal seal, the barangay seal and Touch to start; and the colour of that panel and the top bar: white by default, or a preset or any colour, with a live preview; text turns white or dark to stay readable), and a **Show "Register as a resident"** switch. The kiosk menu only shows what can be used right now: Request a document (when a document is offered at the kiosk), Join an event (when an event is open for kiosk check-in today) Time In / Time Out (when switched on with **Show "Time In / Time Out"**, off by default, and an attendance is open today) and Register (when switched on). With only one choice, tapping the start screen goes straight to it with no menu, and Back returns to the start screen; on an events-only kiosk a scan on the start screen checks in.
- **Officials**: list of barangay officials with position, description and display order.
- Shortcuts to Users, Roles, Paper Templates and the ID Template Designer.
- **Login History**: button on the Users page, see section 1.

**Roles:** view (all roles); edit (Super Admin). Zones need the address permissions.

**Status: Partially working.** The Officials list can be saved and edited but is not used anywhere else yet (not on documents, IDs or any public page).

---

### 16. Activity Logs (Audit Trail)
**Features**
- Record of actions taken in the system: who did it, when, what kind of record, and details.
- Filter by action, record type (including Ordinances & Resolutions), date range and staff member. Ordinance entries link to the measure.
- **Citizen Activity tab** (citizen view page, History card): every log entry about that citizen — profile edits with each field from old to new, photo, tags, hold, archive, Barangay ID release, and entries for their document requests, health check-ups (if the user can view health) and blotter cases — newest first, grouped by day, with the staff member and time, and links to the record. Latest 200 entries; link to the full Activity Logs.

**Roles:** anyone with the activity log permission (all three default roles can view).

**Status: Partially working.** Logged: citizens (including archive, restore, hold and exports), households, blotter, ordinances and resolutions, health check-ups, print paper, events and raffle, winners, ID generation, birthday exports, tags, officials, paper templates, settings and document voiding. Not logged: document creation, approval and release; inventory; users and roles; zones/addresses; document type changes; ID template changes.


### 17. Across the whole system
- **Toast notifications** (top-right) after every create, update and delete: titled Created / Updated / Deleted / Saved from the message, with a countdown that pauses on hover and a close button. Form validation problems show as one error toast listing them. Background saves that fail (no permission, session expired, too many tries, server error) show an error toast. Duplicate green success boxes on the page are hidden; red error boxes stay.
- **Loading bar** at the top of the page while a page opens, a form saves or a search runs.
- **Hidden from search engines** (robots.txt, noindex headers and meta tags).
- **Subscription plan** set per install in `.env` (`SUBSCRIPTION_PLAN`): **Basic** has every module except Budget; **Pro** includes Budget. On Basic the Budget menu, its box on the Roles page, the Budget landing page choice and the Budget activity-log filter are hidden, and Budget pages answer "not found". Budget permissions already given to roles are kept, so moving to Pro restores them. The current plan shows on Settings → Updates.

---

## In the code but not in README.md

- Document requests and certificates: document types, fees and OR numbers, approval, release, void, paper templates with versions, document dashboard and per-type access control.
- Scanning the citizen's Barangay ID QR code with a handheld scanner to start a document request or check someone in to an event.
- Barangay ID cards with a visual ID template designer.
- Citizen hold, archive and restore, minor registration, and tags.
- Raffle and lucky draw system (presence check, multi-winner, grand prize, area filter, undo, winner claiming and export).
- Event eligibility (areas, age, gender, senior/PWD/solo parent/voter, tags) and bulk attendance.
- Inventory releases with printed slips, rentals with deposits and returns, and a reservation calendar (for example the ambulance) that blocks double booking.
- Users and Roles management with custom roles and a per-user start page.
- Activity dashboard and activity logs. The dashboard's **Live Activity Feed** also lists logins (logged in / out, failed, locked out, blocked account, with device and IP) for users who can see Login History, with **All / Activity / Logins** tabs; View all on Logins opens Login History.
- Zones and Addresses, and the officials list in Settings.
- Detailed demographics (voters by zone and age group, households and families).
- CSV and PDF exports for citizens, birthdays, households (CSV) and raffle winners.

## In README.md but not in the code

- **Health Monitoring** (medical history, vaccinations, health records): not built.
- **Website Integration** (announcements, downloadable forms, public site): not built.
- **Attendance export** (attendance sheets): not built.
- **Separate QR card page per citizen** (`/citizens/{id}/qr`): not built. The QR code is printed on the Barangay ID card instead.
- **Household socioeconomic fields** (4Ps, indigent): not built as fields. Citizen tags can be used for this.
- **Birthdays**: the birthday greeting card printout is not built.
- **Inventory**: asset depreciation and "assigned to / location" are not built.
- **Blotter**: separate settlement agreement and document generation are not built. Status "Settled" and the printed blotter report exist.
- **Roles** named Barangay Secretary, Health Worker and SK Officer do not exist. They can be created as custom roles.
- **Excel package** (maatwebsite/excel) is not installed. Exports are CSV files, which open in Excel.

## Broken, half-done, or screen-only

| Item | Problem |
|---|---|
| Deactivating a user | The user can still log in. |
| Public sign-up page | Anyone can create an account. It should be turned off or restricted. |
| Two-step login | Switched on in configuration but has no screens; not usable. |
| Officials list | Saved in Settings but not used anywhere. |
| Activity log coverage | Several modules do not record their actions (see module 14). |
| Password reset | Needs the server's email settings before it works. |
| Leftover theme demo pages | Template sample pages (UI kit, patients, projects, calendar and others) are still in the files but not linked or reachable. They can be removed. |
