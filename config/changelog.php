<?php

/*
|--------------------------------------------------------------------------
| Version history — shown on Settings → Version & Updates
|--------------------------------------------------------------------------
|
| Newest release first. The first entry is the current version.
| To publish an update: add a new entry at the top. Each change has:
|   type   — 'new' | 'improved' | 'fixed'
|   module — the area of the system (used for the filter chips)
|   text   — one plain sentence for barangay staff
|
| Versions before 3.0 were reconstructed from the dated database changes
| and the git history, so they are summaries rather than full lists.
|
*/

return [

    [
        'version' => '3.17',
        'date'    => '2026-12-17',
        'title'   => 'Control number on edited documents',
        'summary' => 'The {{ doc_number }} control number now prints on documents whose text was edited before issuing.',
        'changes' => [
            ['type' => 'fixed', 'module' => 'Documents', 'text' => 'The control number ({{ doc_number }}) came out blank on documents whose text was edited on New Request before saving. The preview now shows the number it will most likely get, and the saved document always prints its real control number (and the OR number once released). Documents already saved this way keep the blank; issue them again if they need the number.'],
        ],
    ],

    [
        'version' => '3.16',
        'date'    => '2026-12-11',
        'title'   => 'Document printing fix',
        'summary' => 'Printing the same document a second time no longer comes out blank.',
        'changes' => [
            ['type' => 'fixed', 'module' => 'Documents', 'text' => 'Printing a document again after the first print sometimes gave a blank page. The print now opens only after the "Print this document?" question has fully closed, so every print shows the document.'],
        ],
    ],

    [
        'version' => '3.15',
        'date'    => '2026-12-10',
        'title'   => 'Menu and buttons follow each role\'s permissions',
        'summary' => 'Every menu item and button now shows only for users whose role allows it. New permissions for the Activity dashboard and for Blotter and Health reports and exports.',
        'changes' => [
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'The Archive page (archived citizens) is now only for users who can archive or restore citizens. Others no longer see it in the menu, cannot open it by link, and when adding a person who is already archived they are told to ask someone who can restore citizens.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Tags can now end on a set date that is the same for everyone (for example a program batch that ends Dec 31), besides Never and After a set time. Changing that date moves it for every citizen with the tag.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'A tag that has ended no longer disappears: it stays on the citizen with Expired on the tag itself, and a tag ending within 30 days says Renew soon with an amber outline. This shows on the citizen page, the Citizens list (table, cards and side panels), Birthdays and the citizen profile PDF. Hover over a tag to see its date. An expired tag still does not count for filters, discounts, ayuda, events or the ID.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Adding or updating a tag on the Tags page now shows a "Tag added" / "Tag updated" message and briefly highlights the tag in the list. Saving Manage Tags on a citizen shows "Tags saved" and highlights the citizen\'s tags.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Staff who can manage tags get a pop-up on the Citizens page listing the citizens whose tags have expired, with the tag and the date it ended. Click a name to open the citizen and renew or remove the tag. Skip for now closes it, but it comes back each time the Citizens page is opened or refreshed until every expired tag is fixed.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'The Remove / Renew / Skip pop-up for an ended tag sometimes did not appear when opening a citizen on a slow connection. It now waits until the page has fully loaded.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Tags page: the add / edit form and the Edit and Delete buttons show only for users allowed to add, change or delete tags.'],
            ['type' => 'new', 'module' => 'Blotter', 'text' => 'New Reports & export permission for Blotter: the Reports page, its print and CSV, and the Print / PDF and Export CSV of the case list. Roles that could view Blotter keep it; take it away on the Roles page.'],
            ['type' => 'improved', 'module' => 'Blotter', 'text' => 'Case page: Edit, Delete, Update Status and adding or changing actions and hearings show only for users allowed to edit or delete blotter cases.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'New Reports & export permission for Health: the Reports page, its print and CSV, and the Print / PDF and Export CSV of the check-up list. Roles that could view Health keep it.'],
            ['type' => 'improved', 'module' => 'Events', 'text' => 'Event page: check-in (QR, manual, bulk add), removing attendance, Close / Reopen, Edit and Delete show only for users allowed to edit or delete events. View-only users see the attendance log full width.'],
            ['type' => 'improved', 'module' => 'Documents', 'text' => 'Request page: Approve, Reject, Release and Print show only for users allowed to edit document requests. Paper Templates: New, Edit, Duplicate and Activate / Deactivate follow the add and edit permissions.'],
            ['type' => 'new', 'module' => 'Roles', 'text' => 'New Activity Dashboard permission. Users without it do not see Activity in the menu and land on the first page they may open after logging in. Every existing role keeps it.'],
            ['type' => 'improved', 'module' => 'Settings', 'text' => 'The Settings menu link now also shows for users who can only open Paper Templates, the ID Template or Login History, and takes them straight there.'],
            ['type' => 'improved', 'module' => 'Settings', 'text' => 'General Info, Officials and Zones & Addresses are view only for users without permission to change them: the save, add, edit, delete and deactivate buttons are hidden.'],
            ['type' => 'fixed', 'module' => 'Settings', 'text' => 'Officials: editing an official works when the system runs in a sub-folder, and removing one now asks with the usual confirmation box.'],
        ],
    ],

    [
        'version' => '3.14',
        'date'    => '2026-12-09',
        'title'   => 'Tags that end, logins in the live activity feed, captain e-signature on IDs',
        'summary' => 'The Live Activity Feed now shows who logged in and out, and failed or blocked login attempts, with tabs to see everything, only record changes, or only logins.',
        'changes' => [
            ['type' => 'improved', 'module' => 'System', 'text' => 'Live Activity Feed (Activity dashboard): logins now appear next to record changes, showing who logged in or out, failed logins, lockouts and attempts on blocked accounts, with the device and IP address. Tabs switch between All, Activity and Logins (the choice is remembered), and View all on the Logins tab opens Login History. Only users who can see Login History see logins here. Hovering over the time shows the exact date and time.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Tags can end. On the Tags page, set a tag to end after a number of days, weeks, months or years (for example Pregnant: 9 months, Solo Parent ID: 1 year). Tagging a citizen fills in the end date, which can be changed on Add / Edit Citizen and in Manage Tags, and bulk tagging uses the usual length. The citizen page shows until when each tag applies, and Ends in N days when it is less than 30 days away.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'When a citizen\'s tag has ended, it no longer counts for filters, discounts, ayuda, events, exports or the ID, and opening the citizen\'s page asks staff to Remove the tag, Renew it to a new date, or Skip for now. Skipping asks again on the next visit until it is removed or renewed. The Tags page shows how many citizens have each tag ending within 30 days or already ended. Removals and renewals are in the Activity Log.'],
            ['type' => 'new', 'module' => 'Barangay ID', 'text' => 'Captain e-signature on the ID: add it from the Barangay list in the ID designer and the captain’s signature uploaded in Settings prints on every ID, sized to the box you draw.'],
            ['type' => 'fixed', 'module' => 'Barangay ID', 'text' => 'Signature Height on the ID print page now makes the citizen’s signature bigger or smaller on designed IDs; before, the up button shrank it and it could not grow.'],
            ['type' => 'fixed', 'module' => 'Barangay ID', 'text' => 'The Captain title on the ID now uses the position set in Settings instead of always saying Barangay Captain.'],
        ],
    ],

    [
        'version' => '3.13',
        'date'    => '2026-12-08',
        'title'   => 'Date format on the Barangay ID',
        'summary' => 'Choose whether dates on the Barangay ID show the short month (Dec 08, 2026) or the whole month (December 08, 2026).',
        'changes' => [
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Barangay ID card designer: a Date format choice, either short month (Dec 08, 2026) or whole month (December 08, 2026). It applies to every date on the card: birthday, date issued, valid until and your added date fields, in the designer preview and on the printed ID. The date issued now uses the short month by default, like the other dates. Each item that shows a date (for example Date Issued) also has its own Date format in its settings: Same as card, short month or whole month.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Barangay ID card designer: it now shows which side you are adding to. A Front / Back switch sits on top of Add to card, the active side has a blue outline and an Adding here badge, and clicking anywhere on a side (or an item on it) makes it active. A newly added item is brought into view and flashes so you can see where it landed. Before, new items went to the front whenever nothing was selected.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Barangay ID card designer: Civil status can be added to the card (Add to card, Personal), and prints the citizen civil status such as Single or Married.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Citizen names now look the same everywhere: the first letter of each word in capitals, for example Juan Dela Cruz instead of JUAN DELA CRUZ or juan dela cruz. Roman numerals stay in capitals (Benjamin III) and Jr or Sr get a dot. Existing names were changed once, and names typed in Add, Edit, Register Minor, online registration, walk-ins and CSV import are saved the same way, so lists, profiles, exports, reports and documents match. The Barangay ID keeps its all-capitals name style, and letters like the enye now print correctly in capitals on the ID.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Add and Edit Citizen: the Address and Residency section shows the Full address as you type it, in the same format as the citizen profile: the house number or Blk / Lot / Phase, the zone, then the barangay, municipality and province from Settings. If those three are not set yet, it says so.'],
            ['type' => 'new', 'module' => 'Users', 'text' => 'Add User can send an invite link instead of a password. Choose Send an invite link (the default) and the new user gets an email with a link to choose their own password, then logs in. The link is also shown on screen to copy and send by chat or text, works once, and lasts 7 days. Until they set it, the user list shows Invited, and the key button sends a new invite. Set a password now still works as before.'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'New kiosk start screen look: a panel at the bottom with the city or municipal seal and the barangay seal, Touch to start with a tapping hand, and a welcome line, and a matching top bar with the barangay seal, name, time and date. Both are white by default; Settings, Kiosks, Start screen look lets you pick another colour (green, blue, navy, maroon and more, or any colour) with a preview, and the text turns white or dark to stay readable. The welcome line can be changed there too (leave it blank for the standard one). The picture progress bars sit centered above the panel, and the pictures no longer slowly zoom in; they stay still and fade from one to the next.'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'The kiosk menu only shows what residents can use right now. Join an event appears only while an event is open for check-in today, Request a document only when a document is offered at the kiosk, and Register as a resident can be turned off in Settings, Kiosks. When only one choice is left, tapping the start screen goes straight to it with no menu, and an events-only kiosk checks in a resident who scans on the start screen.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Zones: for each subdivision, Block, Lot and Phase can take numbers only or letters and numbers too (Blk 4A, Lot 12-B, Phase 2B), next to the Required tick. In addresses, a part that starts with a number gets its label (Blk 4A, Lot 12-B, Ph 2B), while one that starts with a letter is shown as typed with no label, for example a street or building (Sampaguita St., Bldg A), up to 100 characters. The form shows a sample of how the address will look, and the zone list shows which parts take letters. Add / Edit Citizen, Households, online registration, the kiosk, CSV import and registration review all follow the setting.'],
            ['type' => 'improved', 'module' => 'Households', 'text' => 'Relation to family head (Add / Edit Citizen household step, Households, Register Minor) works like Purpose: type to search the list, pick with the mouse or arrow keys and Enter, and if the relation is not there yet (for example Live-in Partner), click Add to save it to the list and choose it. Typing a relation that already exists, in any capitals, picks the existing one instead of adding a copy.'],
            ['type' => 'fixed', 'module' => 'Households', 'text' => 'The household list page buttons no longer show every page number at once. With many households you now get Previous and Next, the first and last page and the pages near the one you are on, and the totals show with commas (Showing 1-8 of 6,428).'],
            ['type' => 'improved', 'module' => 'Documents', 'text' => 'Purposes: a purpose already used on requests can now be deleted, like a tag. You choose which purpose those requests should have instead, they are moved to it, and the old one is removed. Purposes not used yet are deleted straight away as before.'],
        ],
    ],
    [
        'version' => '3.12',
        'date'    => '2026-12-07',
        'title'   => 'Document fees that vary, discounts and signature blocks',
        'summary' => 'A document fee can now be left open so staff type the amount on each request, and each document type can give discounts (or make it free) to PWD, senior citizens, solo parents or anyone with a tag.',
        'changes' => [
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Document types can have a fee that is not fixed (Fee Settings, The fee is not fixed). Staff type the amount on New Request, starting from the usual fee. Kiosk requests come in with the usual fee, and Change fee on the request page sets the real amount before release.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Discounts per document type (Fee Settings, Discounts): give PWD, senior citizens (60 and up), solo parents or anyone with a chosen tag a percent off, and 100% makes it free. The discount is applied by itself on New Request and at the kiosk (the biggest one if several apply), the review step and the request page show it with the original fee, and a document that ends up free needs no OR number and is issued right away when no approval is needed.'],
            ['type' => 'improved', 'module' => 'Documents', 'text' => 'A Template Samples button next to Print Preview (new and edit document type) opens the samples in a new tab, so you can copy a sample and paste it without leaving your work.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Signatures button in the document template editor: insert a ready signature block, either left and right, left and right with one centered below, centered, or right only. Each signer has a label (Prepared by, Approved by), space to sign, the name in bold and the position under it, all centered. The captain block fills in the captain name, signature image and position from Settings, and every part can be edited after inserting. New tag {{ captain_position }}. Document Types, Samples, Snippets also has two new borderless Signatures over line blocks to copy: two columns, and two columns with one centered below.'],
        ],
    ],
    [
        'version' => '3.11',
        'date'    => '2026-12-06',
        'title'   => 'Custom citizen fields, Health and Blotter reports',
        'summary' => 'Add your own citizen fields (required or optional) and print them on documents and IDs. Health and Blotter now have Reports pages, and their lists can be printed, saved as PDF or exported to CSV. Also: full before and after in the citizen edit log, a logo positioner in Settings, a stat bar on BDRRM check-in and layout improvements.',
        'changes' => [
            ['type' => 'new', 'module' => 'Blotter', 'text' => 'Blotter reports (Blotter, Reports): for this month, last month, this quarter, this year or any dates filed, by zone and type: cases filed, still open, settled, referred, dismissed and closed, settlement rate, average days to settle, by status, by type, per zone, how long open cases have been waiting (15 days or less up to more than 60), hearings and other actions, people named in more than one case, and per month. Print it, save it as PDF from the print window, or export it to CSV.'],
            ['type' => 'new', 'module' => 'Blotter', 'text' => 'The blotter case list can be printed (or saved as PDF) and exported to CSV for Excel, using the search, status, type and date filters on screen.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Health reports (Health, Reports): for this month, last month, this quarter, this year or any dates, by zone and type of check-up: check-ups and patients, residents and walk-ins, patients by sex and age, types of check-up, per zone, readings that need attention (high BP, fever, high sugar, low oxygen, BMI), medicines given, referrals and follow-ups, and per month. Print it, save it as PDF from the print window, or export it to CSV.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'The check-up list can be printed (or saved as PDF) and exported to CSV for Excel, using the filters on screen, with vital signs and their readings, complaint, findings, medicines, prescription, follow-up and referral.'],
            ['type' => 'new', 'module' => 'Households', 'text' => 'Households now record whether the house is Owned or Rented, and for a rented house the owner name (required) and contact number. It is asked on New Household and Edit Household (the Edit Address button is now Edit Household), shows on the household details and as an Owned or Rented tag on the cards, is in the CSV export, and changes are kept in the Activity Log. The household list has an Ownership filter (Owned, Rented or Not set), and search also finds the house owner name. A household made from Add or Edit Citizen (Head of Household) takes the citizen Owner or Renter answer, and a renter must give the house owner name. Existing households were filled in from their head answer where it was clear; the rest show Ownership not set until edited.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Month / Year of Stay has a Since birth tick box on Add and Edit Citizen. When ticked, the stay is taken from the birthday and follows it if the birthday is corrected later, and the profile shows (since birth). Minors registered with Register Minor are living here since birth. Citizens whose stay was already their birth month were marked.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Export PDF button on the citizen profile: first tick which parts to include (photo, personal details, address, household, contact, emergency contact, additional fields, tags, notes; the choice is remembered on that computer), then download the profile as a PDF with the barangay letterhead and logos. Each export is kept in the Activity Logs, with the parts left out.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'The Complete Address on the citizen profile now ends with the barangay, municipality and province, for example 310 Mabini St., PUROK 156, Barangay San Jose, Tagaytay City, Cavite.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'A citizen Owner Status (Owner or Renter, and the house owner) now always follows their household. Changing a household to Owned or Rented updates everyone in it, people added to a household take its answer, and on Add or Edit Citizen the field is filled in and locked while the citizen is in, or is joining, a household (change it with Edit Household). Only a citizen who heads a new household, or is in no household, answers it on the form. Existing records were matched to their household.'],
            ['type' => 'improved', 'module' => 'Households', 'text' => 'Households page: the household cards now use the full width, three per row on a computer (two on a tablet, one on a phone), and the full address shows on up to two lines. Clicking a household slides its families and members in from the right, and a long list (two or more families) scrolls inside it while the address, counts and buttons stay in view; close it with the X, the Esc key or by clicking outside. Windows opened from it (family income, Edit Address, Add Family, pick a citizen) show on top of it.'],
            ['type' => 'new', 'module' => 'Households', 'text' => 'A household nobody lives in (no family head and no members) can now be deleted with the new Delete button on the household details. A household that still has residents, or that appears in Ayuda or BDRRM records, cannot be deleted. Deleting is recorded in the Activity Log.'],
            ['type' => 'fixed', 'module' => 'Households', 'text' => 'Two households can no longer have the same address. Editing a household address, or making a citizen Head of Household on Add or Edit Citizen, now checks it too (before, only New Household did), and small differences in capitals or spaces no longer get past it. The message names the household already at that address. If two households really share one address, give each its own Unit / Interior, which the Head of Household step on the citizen form now also asks for.'],
            ['type' => 'fixed', 'module' => 'Documents', 'text' => 'The gender tag on documents and Barangay IDs now prints Female for female citizens (it used to print nothing).'],
            ['type' => 'improved', 'module' => 'BDRRM', 'text' => 'Check-in screen: a stat bar shows who is inside your center right now (households, families, persons, seniors, PWD, children 0 to 17, under 5, pregnant, breastfeeding, solo parents, plus male and female, infants and non-residents). It updates after every save and highlights the numbers that changed.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Add your own citizen fields (Settings, Citizen Fields, Additional fields), such as Blood type, TIN or Religion: short text, long text, number, date, a choice list or Yes / No. Each can be required, shown on Register Minor too, hidden or reordered. They appear under Additional Information on Add Citizen, Edit Citizen and the citizen profile, changes are kept in the Activity Log, and each field has a tag (for example {{ blood_type }}) to print the answer on documents and on the Barangay ID card designer.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Barangay ID card designer: paste Google Fonts links in the new Fonts box, then choose a font for each text on the card (Google fonts or standard ones like Arial, Georgia or Times New Roman). The printed ID uses the same fonts; the printing computer needs internet to load them.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'The Barangay ID card designer now has a Birthplace field (under Personal) to print the citizen place of birth on the card.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Citizens page: the count cards (All citizens, Voters, Seniors, PWD, Solo parents, Minors, Re-verify due) now sit in two rows, so each label fits on one line and all cards are the same height.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'Editing a citizen now records every changed field in the Activity Log with the old and new value and who made the change, including address details, emergency contact, house ownership, notes and photo. Values show as names (zone, civil status, approval status, Male or Female, Yes or No) instead of codes, and a save with no changes is marked as such.'],
            ['type' => 'improved', 'module' => 'System', 'text' => 'Registrations and Detail Updates moved out of the Citizen menu into their own side menu group, Resident Requests, right below Citizen. It shows the total waiting for review, and each item still shows its own count.'],
            ['type' => 'improved', 'module' => 'System', 'text' => 'The side menu remembers whether you collapsed it with the menu button at the top, so it stays collapsed (or open) after a refresh or when opening another page.'],
            ['type' => 'improved', 'module' => 'System', 'text' => 'The side menu is now always dark, in light mode too, and the floating theme settings button is gone from every page. Switch light or dark mode with the moon button at the top.'],
            ['type' => 'improved', 'module' => 'System', 'text' => 'On phones, the menu now slides in from the left instead of the right, and the top bar is always dark (in light mode too) to match it.'],
            ['type' => 'improved', 'module' => 'System', 'text' => 'The top bar now shows the barangay and municipality logos (from Settings) where the search button used to be.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Settings, Zones: drag zones into any order. Every zone list (citizen forms, filters, reports, the kiosk and the online registration form) follows that order, and an A to Z button puts them back in name order with PUROK 2 before PUROK 10. New zones go to the end of the list.'],
            ['type' => 'improved', 'module' => 'Settings', 'text' => 'Uploading the barangay or municipal logo now opens the same picture positioner as citizen photos: drag, zoom, center, rotate or straighten it. The logo is saved as a see-through PNG, so it shows without a white box, and the whole logo is shown instead of being cut into a circle.'],
        ],
    ],

    [
        'version' => '3.10',
        'date'    => '2026-12-05',
        'title'   => 'Ayuda, Education Assistance and BDRRM',
        'summary' => 'Three new modules: Ayuda (aid lists from rules, released by scanning the Barangay ID, with a dashboard and reports), Education Assistance (scholarships with a requirements checklist) and BDRRM (disaster incidents and evacuation center check-in by household).',
        'changes' => [
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Ayuda: set up an aid distribution step by step (what is given, who receives, who qualifies, review), given per citizen, per family or per household.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Choose cash, goods or both. Goods are picked from items registered in Inventory with a quantity per recipient; stock goes down with each claim (shown in the item history) and goes back if a claim is undone.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Stock check for goods: the review step and the ayuda page show how much is needed against what is in stock, and a claim is refused with an "Out of stock" message when an item runs out.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Rules decide who qualifies: senior citizens, PWD, solo parents, registered voters and any tags (matching any or all of them), limited to chosen zones, an age range or sex. A live count per zone shows who qualifies while you set the rules. A family or household qualifies when any member does.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'The recipient list is made from the rules and can be updated later (new qualifiers added, those who no longer qualify removed), with people added or removed by hand.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Release screen for distribution day: scan the Barangay ID or type a name to see at once if the person can claim, already claimed, or is not on the list, then release with one click or Enter. Each person, family or household can claim only once.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'For a per family or per household ayuda, choose whether only the head can claim, or any member can claim for the head. Who actually received it is recorded.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Claim stubs: print QR stubs (8 per page, to cut out) for everyone not yet claimed, per zone or one person at a time, and hand them out before distribution day. Scanning a stub on the release screen releases the ayuda of that person, family or household, even without a Barangay ID; stubs for another ayuda or already used are refused, and the list shows who claimed with a stub.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Per-zone report (on the list, claimed, not yet, cash released) and a printable list per zone with a signature column, for everyone, the claimed or the not yet claimed.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Ayuda Dashboard (Ayuda → Dashboard): totals, per ayuda and per zone claimed vs not yet, cash released, goods given from Inventory against stock, claims over time, why people qualified and who received the most, filtered by year, ayuda and zone.'],
            ['type' => 'new', 'module' => 'Ayuda', 'text' => 'Ayuda reports: a printable summary report with signature lines, and a CSV download of every recipient (all, claimed only or not yet claimed) for the chosen filters.'],
            ['type' => 'new', 'module' => 'BDRRM', 'text' => 'BDRRM: list your evacuation centers once (zone, capacity, contact person), then open an incident (typhoon, flood, fire, earthquake …) with its alert level, affected zones and the centers that are open.'],
            ['type' => 'new', 'module' => 'BDRRM', 'text' => 'Evacuation check-in: staff at a center scan any Barangay ID (or type a name) and see the whole household grouped by family, with a banner showing their center and steps 1 to 3 to guide them. Tap Here for each person who came, or Not here and pick where they are: safe with relatives, stayed home, back home, injured or in hospital, missing or deceased. Seniors, PWD, solo parents and young children are flagged, and pregnant or breastfeeding mothers can be marked. Each person has an Undo, and a sentence says exactly what Save will do.'],
            ['type' => 'new', 'module' => 'BDRRM', 'text' => 'Non-residents (visitors, people from other barangays) can be checked in with a name, age and sex, grouped by the family they came with.'],
            ['type' => 'new', 'module' => 'BDRRM', 'text' => 'Incident dashboard: persons, families and households inside each center against its capacity (with seniors, PWD and children per center), people served so far, safe elsewhere, missing, injured and deceased; persons and households per group inside (infants, children 1 to 4 and 5 to 17, adults, seniors, PWD, solo parents, pregnant, lactating); and per zone how many households are fully accounted for or in a center, with a list of households that still have members not accounted for.'],
            ['type' => 'new', 'module' => 'BDRRM', 'text' => 'Evacuee list per center or for everyone, with filters, check out (back home), transfer to another center or change the status of many people at once, and a printable masterlist grouped by family with totals of households, families, persons, male and female, and persons and households per group. Closing an incident checks out everyone still inside.'],
            ['type' => 'new', 'module' => 'Education', 'text' => 'Education Assistance programs: set the amount per release, the number of slots, the school levels covered (Elementary, JHS, SHS, College, Vocational) and the requirements students must submit.'],
            ['type' => 'new', 'module' => 'Education', 'text' => 'Add students from the citizen records by name or by scanning their Barangay ID, with their school, school address, and whether the school is in the province, in Metro Manila or elsewhere. Schools typed before are suggested.'],
            ['type' => 'new', 'module' => 'Education', 'text' => 'Requirements checklist: tick each document as it comes in and see at a glance who is complete. A student can only be approved once every required item is in, and only while slots are left.'],
            ['type' => 'new', 'module' => 'Education', 'text' => 'Statuses: For review, Approved, Waitlisted, Released, Not approved and Cancelled, with the reason and who decided.'],
            ['type' => 'new', 'module' => 'Education', 'text' => 'Record each release (amount, date, who received it, voucher no.), or tick many approved students and mark them released at once on payout day. Print an acknowledgment sheet with a signature column, or a masterlist of beneficiaries.'],
            ['type' => 'new', 'module' => 'Education', 'text' => 'Education dashboard: students and amount released per zone, by school level, by school location and by status, top schools and releases per month. Filter by program, school year or zone.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Citizen profile: new Ayuda tab (ayuda given to the person or to their family or household) and Education tab, both also shown in All Transactions.'],
            ['type' => 'new', 'module' => 'Roles', 'text' => 'New Ayuda permissions (view, add, edit, delete, release) and Education Assistance permissions (view, add, edit, delete, approve, release) and BDRRM permissions (view, check-in, manage).'],
        ],
    ],

    [
        'version' => '3.9',
        'date'    => '2026-12-01',
        'title'   => 'Import citizens from a CSV file',
        'summary' => 'Add many residents at once from a spreadsheet, checked row by row before anything is saved.',
        'changes' => [
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Import CSV: download a template, fill it in Excel or Google Sheets and upload it to add many citizens at once. Every row is checked first (missing details, wrong zone, people already recorded), and only the rows that pass are imported. Households and photos are added afterwards.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Citizens list: people who are not yet in a household now show a red "Not assigned" label in the Household column instead of a blank dash.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Purposes page (Document Types → Purposes): add, rename, hide or delete the purposes offered on New Request and the kiosk, and see how often each was used. The list is sorted A–Z, or switch to Manual and drag the rows into any order. Renaming can also fix the spelling on past requests.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'The Remarks typed on a new request can now be printed on the document: put {{ remarks }} in the document type\'s template. Without it, Remarks stay an office-only note.'],
            ['type' => 'new', 'module' => 'Roles', 'text' => 'New Citizens permission "import" decides who can import citizens from a CSV file.'],
        ],
    ],

    [
        'version' => '3.8',
        'date'    => '2026-11-29',
        'title'   => 'Barangay IDs open on today',
        'summary' => 'The Barangay IDs page now shows the IDs issued today first, with quick date choices.',
        'changes' => [
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Barangay IDs: the list now opens on the IDs issued today. The Date Issued filter has Today, Yesterday, Last 7 days, This month, Custom range (from and to dates) and All time.'],
        ],
    ],

    [
        'version' => '3.7',
        'date'    => '2026-11-26',
        'title'   => 'Automatic backups, voter re-verification, walk-in "Care of"',
        'summary' => 'Weekly backups of the database and uploads to Google Drive. Voters whose verification expired are checked against the COMELEC list before their next document. Walk-in document requests must name the resident who vouches for them. A role can be allowed to issue every document type.',
        'changes' => [
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Settings → Backups (Super Admin only): every Friday at 2:00 AM the whole database and all uploaded photos and files are saved in a password-protected backup, copied to Google Drive in a folder named after the barangay (e.g. "BSS Backups – Barangay San Jose"), and only the newest 4 backups are kept (older ones are deleted automatically, also in Google Drive). The page shows the last good backup, lets you back up now or download a backup, and every Super Admin gets an email if a backup fails.'],
            ['type' => 'new', 'module' => 'Roles', 'text' => 'Roles → Document Types (Issue) has an "All document types, including ones added later" box. Tick it and the role can issue every type, and any new document type is included automatically, so roles do not need to be updated each time a type is added.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Voter re-verification: a voter verification is good for as long as the Barangay ID validity (Settings → General Info, e.g. 2 years). When an expired voter is picked on New Request, a small pop-up asks staff to check the COMELEC master list first (choosing "Later" keeps a yellow reminder on the page and the request waits): type the precinct number again ("Still a voter", verified for another period), or choose "Not on the list" and then "Still lives here" (marked not a voter, the request continues) or "Moved out" (moved to the Archive). Each check is saved in the citizen history. At the kiosk, an expired voter is asked to go to the counter.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Walk-ins must now have a "Care of": when a document is requested for a walk-in, pick the registered resident who vouches for them (not a walk-in, not on hold). It shows on the review, in the Remarks of the request ("Walk-in, care of …") and as "c/o …" in the Requests list, and certificates can print it with {{ care_of }} and {{ care_of_address }}.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Citizens list: a "Re-verify due" count card and a Voter verification filter (Verified current / Expired) show which voters must be checked against the COMELEC list. The citizen profile shows until when the verification is good, or "Expired — re-verify".'],
            ['type' => 'fixed', 'module' => 'Roles', 'text' => 'Document Types (Issue) no longer lists types that were deleted (they showed as a number). Types are listed by name, and inactive types are marked "inactive — not offered on requests".'],
        ],
    ],

    [
        'version' => '3.6',
        'date'    => '2026-11-25',
        'title'   => 'Citizen Fields settings, duplicate check, faster Citizens list',
        'summary' => 'Adding a citizen now checks every record and warns about likely duplicates. The Citizens list gets count cards, bulk actions, saved filters, a quick view, a column chooser and a phone-friendly layout.',
        'changes' => [
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Settings → Citizen Fields: choose which citizen details are required (e.g. middle name, photo, contact no., emergency contact) and whether a contact no. or email must be unique. Add Citizen, Edit and Register Minor follow it, and required fields get a red *. You can also make the middle name part of the duplicate-person check.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Duplicate check: adding a citizen, registering a minor or editing a name or birthday now checks every record, including archived citizens, walk-ins and other zones. The same name and birthday cannot be saved; an archived match points you to the Archive to restore the person instead. Capital letters, extra spaces and dots no longer let a duplicate slip through.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Possible duplicates appear while you type: same birthday with a close name (a typo, "Ma." for "Maria"), or the same name with a different birthday. Each one opens for comparison, and you tick "This is a different person" to save anyway.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'Barangay ID text fields: placeholders now work however they are typed — {{Municipality}}, {{ address }} and {{ADDRESS}} all fill in — and {{Barangay}} and {{City}} can be used for the barangay name and city. Before, a tag with a capital letter printed as-is on the card.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Photo positioning window: labelled Zoom with − / + buttons, a Straighten slider for tilted photos, a Brightness slider for dark photos, a Reset button, and a live preview of how the photo will look on the ID. It is wider on computers and stacks neatly on phones.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'Barangay ID: when uploading or taking a picture, the "Position the photo" window now appears in front of the Generate ID window instead of hidden behind it.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Citizens list: the Advanced Filter panel closes after you click Apply Filter (or press Enter), so the results are right in view. A "Filtered by" row then lists every filter in plain words (e.g. Voters only · PWD · Age: 18–25 · Zone: Purok 1), and each one has an × to remove just that filter, plus Clear all. The row also shows how many citizens match (e.g. "1,245 citizens found").'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Count cards above the Citizens list: All citizens, Voters, Seniors, PWD, Solo parents and Minors. Click one to show just that group. The numbers follow your other filters, so with a zone or search picked they count only that zone or search.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Tick several citizens (or a whole page) to add or remove a tag, export only those, or set them inactive in one go. Ticks stay while you move between pages.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Saved filters: save the current filters under a name (e.g. "Purok 1 · Seniors · Voters") and bring them back with one click. You can share a saved filter with all staff.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Click a citizen name in the list for a quick view: photo, contact, address, household, ID validity and recent activity, without leaving the list.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Columns button on the Citizens list: hide columns you do not need, and add more details as columns: contact no., email, place of birth, citizenship, occupation, precinct no., resident since, house ownership, Barangay ID released, verified and emergency contact. Use the up / down arrows to change the order of the columns. Show all, Default and Hide all buttons; your choice and order are remembered on that computer.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'On phones the Citizens list shows one card per citizen instead of a wide table you had to scroll sideways.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'Citizens list: the "Non-PWD" and "Not Solo Parent" filters now work, and choosing Voter: All really shows everyone instead of voters only.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'Export now uses the filters currently on the list. Before, it could use the filters from when the page was first opened, and it ignored tag and household filters.'],
            ['type' => 'new', 'module' => 'Households', 'text' => 'Households page: a "Not in a household" card shows how many citizens are not in any household yet. Click it for the list (search, zone, and sort by newest registered, name or age; your sort is remembered), then start a new household with that person as head, or add them to the household you have open. It replaces the Avg / Household card.'],
        ],
    ],

    [
        'version' => '3.5',
        'date'    => '2026-11-24',
        'title'   => 'Faster Birthdays page, PWD / Solo Parent / Senior on IDs',
        'summary' => 'The Birthdays page opens much faster, and Barangay IDs can show whether the holder is PWD, a solo parent or a senior citizen.',
        'changes' => [
            ['type' => 'improved', 'module' => 'Login', 'text' => 'The login page shows the barangay logo, name and city uploaded in Settings, and is easier to use on phones: bigger fields and button, a show/hide password eye, and no zooming in when typing.'],
            ['type' => 'fixed', 'module' => 'Login', 'text' => 'Remember me now keeps you logged in on that device: logging out on one computer or phone no longer logs out the others, and the email stays filled in (with the box ticked) next time. The Forgot password link was removed from the login page.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'The Birthdays page loads much faster and no longer stalls or times out on barangays with many residents. Months, days, today, the next 7 days and the counts all work as before.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Citizens filter: type an exact age range (e.g. 18 to 25) in the new From / To boxes, or tap a quick range (0–17, 18–25, 15–30 SK, 18–59, 60+). The slider still works and follows the boxes, and the boxes work even when the slider cannot load.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'ID Card Designer: new Sector fields (PWD, Solo parent, Senior citizen, All sectors) print the label only when it applies to the citizen, and any item can be set to "Show only if" the citizen is PWD, a solo parent, a senior or a voter, so a badge appears only on those IDs.'],
        ],
    ],

    [
        'version' => '3.4',
        'date'    => '2026-11-23',
        'title'   => 'Accounts limited to their zones',
        'summary' => 'An account can be limited to one or more zones, so zone staff only see the residents and records of their own area.',
        'changes' => [
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Zones for each account: when adding or editing a user, the Super Admin can tick the zones that account handles (one or many). After logging in, that account only sees citizens, households, Barangay IDs, birthdays, document requests, health check-ups, holds and blotter cases from those zones, and can only add residents to those zones. Leave every zone unticked to see all zones. The Users list shows the zones under each account.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Type of check-up: every check-up now has a type, picked from a list (General consultation, Blood pressure check, Prenatal check-up, Immunization and more) or typed in. A new type is saved for next time, the same way document purposes work. The type shows on the check-up, the printed record and the list.'],
            ['type' => 'improved', 'module' => 'Health', 'text' => 'The check-up list can be filtered by type of check-up and by date: Today, 1 week, 1 month or a custom From–To range. Clicking a type on the list shows only that type.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Pets (Citizen → Pets): record the pets of each resident with a photo, kind of pet (Dog, Cat, Bird and more, or type a new kind), breed, sex, color, birth date, spayed/neutered, last anti-rabies shot, status (Active, Lost, Deceased) and notes. The list shows pets as cards with counts per kind and can show only pets whose anti-rabies is due. Each citizen profile has a Pets card with an Add pet button. Pets has its own permissions on the Roles page.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Position the photo: whenever a citizen photo is uploaded or taken (adding or editing a citizen or minor, creating a Barangay ID, or requesting a document), a square frame with a face guide opens first. Drag to move the picture, zoom with the slider, mouse wheel or two fingers, rotate it, or press Center. The saved photo is exactly what is inside the frame, so it fits the ID and certificates.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'House owner for renters: when a resident is marked Renter / Others, the citizen form asks for the name of the house owner. It shows on the citizen profile, in the citizen export, on the online registration form (optional for the resident) and on the registration review page.'],
            ['type' => 'fixed', 'module' => 'Households', 'text' => 'Residents saved as Approved now show in the list when picking a household head or member (before, only residents marked Pending were listed). Only Rejected residents are left out.'],
            ['type' => 'fixed', 'module' => 'Events', 'text' => 'Residents saved as Approved can now be added to an event and are counted in bulk add (before, only residents marked Pending were included). Only Rejected residents are left out.'],
        ],
    ],

    [
        'version' => '3.3',
        'date'    => '2026-11-22',
        'title'   => 'Kiosk on phones, with camera scan',
        'summary' => 'The kiosk fits a phone screen and can scan the Barangay ID with the phone camera.',
        'changes' => [
            ['type' => 'new', 'module' => 'System', 'text' => 'Subscription plans: Basic includes every module except Budget, Pro includes Budget. On Basic, Budget is hidden from the menu, the Roles page and the landing page choices, and its pages cannot be opened. The current plan shows on this page next to the version.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'ID card designer: each field, photo or QR code can be given an ID and a class, so the Custom CSS can style that one item (for example #full-name { letter-spacing: 1px; }). The style shows on the designer and on the printed ID.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Login History (Login History button on the Users page): every login, wrong password, lockout, blocked account and log-out, with the date and time, account, device and IP address. Shows the totals for today and can be filtered by account, date or IP. Roles that can see Activity Logs get it automatically. The Users list now shows the last login of each user.'],
            ['type' => 'fixed', 'module' => 'Settings', 'text' => 'Adding a new zone/address in Settings → Addresses works again (it stopped with a "Field id has no default value" error).'],
            ['type' => 'fixed', 'module' => 'Login', 'text' => 'Accounts switched to Inactive in Users can no longer log in. The login page now also shows why a login failed (wrong password, locked for a while, or account deactivated).'],
            ['type' => 'new', 'module' => 'Kiosk', 'text' => 'Log out from the kiosk: a small log-out icon at the top right of the kiosk screens asks to confirm, then signs the kiosk account out.'],
            ['type' => 'new', 'module' => 'Kiosk', 'text' => 'Scan with camera: on a phone or tablet, the Scan your ID step has a Scan with camera button that reads the QR code on the Barangay ID with the device camera — no USB scanner needed. At an event check-in, the camera opens again for the next resident. The USB scanner still works as before.'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'The kiosk works on phones: the menu, ID scan, details check, document list, purpose, preview, events and queue number now fit the screen without anything cut off on the right, and the buttons at the bottom keep their labels on one line. Turning the phone sideways also works.'],
            ['type' => 'fixed', 'module' => 'Kiosk', 'text' => 'Start screen pictures and the barangay logo now show when the kiosk is logged in with a kiosk account (before, only admin accounts saw them). Pictures are also resized to a phone-friendly size when added in Settings → Kiosks, and pictures added before this update are converted automatically.'],
        ],
    ],
    [
        'version' => '3.2',
        'date'    => '2026-11-21',
        'title'   => 'Forgot password, safer login and blotter holds',
        'summary' => 'Forgot password now works, the login page is better protected against password guessing, and staff can put a blotter party on hold right from the case.',
        'changes' => [
            ['type' => 'fixed', 'module' => 'Login', 'text' => 'Forgot password on the login page now works: enter your email and get a link to set a new password (the same barangay-branded email as Reset password in Users). The page gives the same answer whether or not the email has an account, and limits how often it can be asked.'],
            ['type' => 'improved', 'module' => 'Login', 'text' => 'Stronger protection against password guessing: after 5 wrong passwords an account is locked on that device for 1 minute, and each lockout after that lasts longer (5 minutes, 15 minutes, then 1 hour). A correct login clears it. One device can also make at most 20 wrong attempts a minute across all accounts.'],
            ['type' => 'new', 'module' => 'Blotter', 'text' => 'Hold someone from a blotter case: on the case page, a complainant or respondent who is linked to a citizen record has a Hold button that stops them from being issued documents until the hold is lifted. The reason is filled in with the case number, the hold shows on the case, and the citizen’s Hold History links back to the case. Lift hold works from the case page too.'],
        ],
    ],
    [
        'version' => '3.1',
        'date'    => '2026-11-19',
        'title'   => 'Health printout, Print Paper page and a simpler raffle',
        'summary' => 'Print a health check-up on the barangay letterhead, choose every printout’s paper on its own Settings page, and run the raffle on one screen.',
        'changes' => [
            ['type' => 'new', 'module' => 'Kiosk', 'text' => 'Self-service kiosk for the barangay hall: a picture slideshow, then tap to start and choose Request a document or Register. Residents scan their Barangay ID with a USB QR scanner, pick the document and purpose, check a preview of the actual document, and get a queue number (K-001…). Every kiosk request waits for approval, and staff print it at the counter.'],
            ['type' => 'new', 'module' => 'Kiosk', 'text' => 'Check your details: right after scanning, the kiosk shows the resident’s record (name, birthday, address, civil status, mobile and email partly hidden, occupation, voter, groups, emergency contact) and asks “Are these your details?”. Tap Yes, all correct to continue, or Update my details to fix contact, civil status, occupation, address, voter/precinct or emergency contact. Name, birthday and sex are changed at the counter only.'],
            ['type' => 'new', 'module' => 'Kiosk', 'text' => 'Join an event: a third choice on the kiosk menu. Residents scan their Barangay ID and tap Join on today’s event (no details check, just 2 steps: Scan ID → Event) to check themselves in (shown as “kiosk” in the attendance list). The event’s areas and rules still apply, and the kiosk says why if someone can’t join or is already in. Events in the next two weeks show as “Check-in opens on …”. After a check-in the kiosk goes straight back to the event Scan your ID screen (after 8 seconds, or tap Next resident) and stays there, ready for the next person in line. That screen shows what the check-in is for (“Checking in for: Christmas Gift Giving · 8:00 AM · Covered Court · Raffle”, or a list when several events run today), and the menu card shows “Today: …”.'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'Livelier kiosk background after Tap to start: soft colour shapes (blue, mint, peach, lilac) drift slowly behind every screen, with a light dot pattern at the edges and a few faint outline shapes. It is light on the tablet, and stays still on devices set to reduce motion.'],
            ['type' => 'new', 'module' => 'Events', 'text' => 'Allow check-in at the kiosk: a new option on the event form (Check-in & Raffle card). Only events with it turned on appear at the kiosk, on the event day or while reopened.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Detail Updates (Citizens menu, for users who can edit citizens): changes residents asked for at the kiosk, shown as on record → change to. Approve updates the citizen record and its activity log; Reject keeps it as it was. A bell notification and a menu badge show how many are waiting.'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'The kiosk now needs a login: an account with the new Kiosk permission (Roles → Kiosk → use). Any tablet or computer can be the kiosk — just open the kiosk address and log in, no device pairing. A ready-made Kiosk role has only that permission, and accounts with it are kept on the kiosk screen — they can’t open any staff page. Kiosk screen can also be chosen as a user’s landing page.'],
            ['type' => 'new', 'module' => 'Users', 'text' => 'Reset password: a key button on each user in Users emails them a link to set a new password (works once, for 60 minutes). The email carries the barangay name, logo and address. Their old password keeps working until they set the new one. If email isn’t set up on the server, you get the link to copy and hand over instead. Needs the new Users → reset permission (Roles).'],
            ['type' => 'new', 'module' => 'Login', 'text' => 'Set a new password page for reset links, with show password and a match check. After saving, the login page says the password was reset.'],
            ['type' => 'fixed', 'module' => 'Login', 'text' => 'Remember me on the login page now works, keeping you signed in on that device (the kiosk tablet uses it to stay logged in).'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'Modern kiosk design: a glass top bar with a 1-2-3-4 step guide, a greeting for the time of day, large gradient menu cards, an animated ID card on the scan screen with a live "Ready" status, document cards with fee badges, purpose choices with check marks and a bottom bar that shows your choice, a preview with icon summary, and a ticket-style queue number. The start screen shows a progress line per picture and a pulsing Tap to start button.'],
            ['type' => 'improved', 'module' => 'Kiosk', 'text' => 'The kiosk fits tablets held either way: in portrait the menu buttons stack, the document preview scrolls on its own so Yes, send request stays on screen, and the main buttons span the full width. Short landscape screens (1024 × 768) fit each step without scrolling, and the preview resizes when the tablet is turned.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Settings → Kiosks (Super Admin): the kiosk address with a Copy button, the accounts that can open the kiosk, and upload the start screen pictures with captions and order.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Offer at the kiosk switch on each document type. Kiosk requests show their queue number in the request list, with a From kiosk filter, and staff get a bell notification for each one.'],
            ['type' => 'improved', 'module' => 'Registrations', 'text' => 'Register at the kiosk: the same registration wizard, with a Cancel button and an automatic return to the kiosk start screen when left idle.'],
            ['type' => 'improved', 'module' => 'Registrations', 'text' => 'Privacy: rejecting an online registration now deletes the person’s photo and ID copies (the typed details and reason are kept). Approving moves the photo to the citizen instead of keeping a second copy.'],
            ['type' => 'fixed', 'module' => 'Security', 'text' => 'Uploaded-file folders can no longer be listed in a browser on any server setup.'],
            ['type' => 'fixed', 'module' => 'Barangay ID', 'text' => 'Barangay IDs now fit ID card printers: each side prints on its own CR80 card page with no margins, instead of one tall sheet with both sides.'],
            ['type' => 'improved', 'module' => 'Households', 'text' => 'The household list now takes three quarters of the page, with household cards side by side; the selected household opens in the right quarter.'],
            ['type' => 'improved', 'module' => 'Households', 'text' => 'New Household, Add Family and Add Member now open with the list of citizens not yet in a household, page by page — pick right away or type to narrow it down. Citizens already in a family no longer appear.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Activity tab on the citizen page: everything recorded about the person — profile edits (each field from old to new), photo, tags, hold, archive, Barangay ID, and their documents, health check-ups and blotter cases — grouped by day, with who did it and when. Shown to users who can see the Activity Logs.'],
            ['type' => 'new', 'module' => 'Barangay ID', 'text' => 'Add the ID photo while creating a Barangay ID: Take photo with the webcam or phone camera, or Upload photo. It is saved as the citizen’s profile photo and printed on the ID.'],
            ['type' => 'new', 'module' => 'Barangay ID', 'text' => 'Sign with pen: the citizen can sign on screen with a signature pad, pen tablet, touchscreen or mouse, and the signature goes straight onto the ID. Uploading a photo of the signature still works.'],
            ['type' => 'new', 'module' => 'Barangay ID', 'text' => 'Print setup on the ID print page: ID card printer or plain paper (with cut lines), front + back, front only or back only, and a fine-tune to move or resize the card if the printer is slightly off.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Prescription (reseta) for medicines not available at the health station: write the medicine, quantity and how to take it on the Medicines step (or when editing), then Print reseta on half letter, A5, letter or A4. Nothing comes out of stock.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Print a check-up record (patient, vital signs with flags, consultation, medicines given and signature lines) with the Print button on the check-up page.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Print Paper now has its own page in Settings. Choose the paper template (and version) for the Blotter Report, Inventory Release Slip, Document Fee Summary and Health Check-up Record in one place.'],
            ['type' => 'improved', 'module' => 'Settings', 'text' => 'The General Info page no longer includes the Print Paper choices.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Registration Links (Super Admin only): create a link or QR code residents use to register themselves online, with an optional expiry date and registration limit. Links can be turned off or deleted at any time.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'The online registration pages now open in light mode, with a Dark mode / Light mode button at the top. The choice is remembered on that phone or computer and is separate from the staff theme.'],
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'A registration whose PWD / Solo parent / Senior ID was marked Not valid no longer shows that group as Yes: the Registrations list shows it crossed out in red, and the details say “No — ID marked Not valid”.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Reviewing an online registration: every field can be corrected before approving (for example a wrong precinct number), with Save changes only or Approve. Corrections are recorded in the activity log.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'ID check on approval: each Senior / PWD / Solo parent ID sent with a registration must be marked Verified or Not valid (with an optional note). A Not valid ID means the citizen is added without that group; the check and who made it are saved in the citizen’s note.'],
            ['type' => 'new', 'module' => 'System', 'text' => 'Notifications in the top-bar bell: staff who approve citizens get a notification when someone registers online (with Senior / PWD / Solo parent shown). Click it to open the registration; it clears for everyone once the registration is approved or rejected. An open page checks for new ones every minute and shows a pop-up.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'The online registration form is now a step-by-step wizard with large text, large fields and big buttons, made easy for senior citizens: About you, Address, Contact, Groups & proof, Photo & emergency contact, then a Review page before sending.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Online registration asks for proof: ticking Senior citizen (shown only for ages 60+), PWD or Solo parent requires a picture of the front and back of that ID. Staff see the ID pictures on the review page; they are kept private and never shown publicly.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Online Registrations under Citizen: review what residents sent through a registration link, see possible duplicates (same name and birthday), then Approve to add them to the citizens list or Reject with a reason. Unapproved registrations never appear in citizen lists, events or households.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'When a document prints the person’s photo (like Barangay Clearance), the request form shows the current photo with Retake photo and Upload new — for residents and walk-ins. The new photo is saved to the person’s profile and printed on the document.'],
            ['type' => 'new', 'module' => 'Ordinances', 'text' => 'Add your own category to an ordinance or resolution: choose “+ Add new category…” in the Category list and type the name. It is then listed with the other categories, including in the filter on the list page.'],
            ['type' => 'new', 'module' => 'Ordinances', 'text' => 'Activity Logs has an “Ordinances & Resolutions” filter, and each entry links to its measure.'],
            ['type' => 'improved', 'module' => 'Dashboard', 'text' => 'The Activity dashboard no longer shows Budget: the disbursed card, voucher charts and recent vouchers were removed, and budget actions are left out of the activity feed, charts and staff counts. An Upcoming Events card takes the budget card’s place.'],
            ['type' => 'new', 'module' => 'System', 'text' => 'A notification pops up at the top right after every add, edit or delete — titled Created, Updated or Deleted — and form problems or failed saves show as a red notification.'],
            ['type' => 'improved', 'module' => 'System', 'text' => 'A loading bar at the top of the page shows while a page opens, a form saves or a search runs.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Document types can use the “Latest” paper template version: it always follows the template’s current version and switches automatically when a new version is saved. Pinning a specific version still works.'],
            ['type' => 'new', 'module' => 'Birthdays', 'text' => 'Pick a single day: choose a month, then a day (e.g. April → 20) from the day bar, which shows how many celebrants each day has. The list, summary and export follow the day, and previous / next move one day at a time.'],
            ['type' => 'fixed', 'module' => 'Birthdays', 'text' => '“+N more” on the Today and Next 7 days cards now shows everyone celebrating that day right there, with Show less to collapse it.'],
            ['type' => 'improved', 'module' => 'Birthdays', 'text' => 'Birthdays page redesigned: a month strip with each month’s count, quarter buttons, previous / next, and a summary of celebrants, male / female and milestones.'],
            ['type' => 'new', 'module' => 'Birthdays', 'text' => 'Today and Next 7 days cards with photos, the age each person turns, and a call button.'],
            ['type' => 'new', 'module' => 'Birthdays', 'text' => 'Milestone birthdays are marked: turning 18 (can register to vote), 60 (senior citizen) and 80, 85, 90, 95, 100 (Centenarians Act cash gift).'],
            ['type' => 'improved', 'module' => 'Birthdays', 'text' => 'The list is grouped by day, filters apply as soon as you pick them, it shows 50 at a time so big months open quickly, and phones get a card view.'],
            ['type' => 'improved', 'module' => 'Users', 'text' => 'Only the Super Admin can give, change or remove a user’s role. Other staff who manage users can still add users and edit their details.'],
            ['type' => 'improved', 'module' => 'Users', 'text' => 'Super Admin accounts can only be edited or deactivated by a Super Admin, and a Super Admin cannot remove the role from their own account.'],
            ['type' => 'improved', 'module' => 'Ordinances', 'text' => 'The log now shows what changed: title, number, status, dates, votes, authors, amends/repeals and the signed copy, each from old to new. Removing a timeline entry is logged too.'],
            ['type' => 'new', 'module' => 'Ordinances', 'text' => 'Change history on each ordinance or resolution page (for users who can see the Activity Logs), with a link to its full history.'],
            ['type' => 'improved', 'module' => 'Events', 'text' => 'The raffle opens straight to the draw screen from the event page (Open Raffle). Staff must be logged in and allowed to edit events.'],
            ['type' => 'improved', 'module' => 'Events', 'text' => 'Removed the PIN, the shareable link and the separate Display and Controller screens. To show the draw on a projector, open the raffle on the laptop connected to it.'],
            ['type' => 'fixed', 'module' => 'Events', 'text' => 'A single raffle winner must now be on the event’s attendance list before it is saved.'],
        ],
    ],

    [
        'version' => '3.0',
        'date'    => '2026-11-15',
        'title'   => 'Health check-ups, Ordinances and a better Documents page',
        'summary' => 'Two new modules (Health Check-ups and Ordinances & Resolutions), a redesigned Document Requests page with a Fee Summary, a reservation calendar for inventory, event eligibility rules, and finer role permissions.',
        'changes' => [
            // Health
            ['type' => 'new', 'module' => 'Health', 'text' => 'Health Check-ups: record libreng check-ups and walk-in consultations for citizens (search or scan the Barangay ID) or for people not in the records.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Vital signs with live flags (e.g. High BP stage 2, Fever, Overweight) and BMI calculated automatically.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Consultation notes: complaint, findings, advice, referral and follow-up date. The list shows follow-ups due in the next 7 days and high BP this month.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Medicines given at a check-up come out of Inventory stock. For citizens, a released Inventory release is created automatically.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'New check-ups use a step-by-step wizard: Patient → Vital signs → Consultation → Medicines → Review, with a check on each step.'],
            ['type' => 'new', 'module' => 'Health', 'text' => 'Health tab on the citizen profile, and check-ups appear in All Transactions.'],
            // Ordinances
            ['type' => 'new', 'module' => 'Ordinances', 'text' => 'Ordinances & Resolutions: numbering per year, authors and sponsors, readings timeline, votes, veto, and amend / repeal links.'],
            ['type' => 'new', 'module' => 'Ordinances', 'text' => 'Upload the signed copy (PDF or photo); it is kept private to users who can view ordinances.'],
            // Documents
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Fee Summary on Document Requests: possible income by document type (collected, awaiting release, short), following the filters.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Printable Fee Summary report on the barangay letterhead chosen in Settings → Print Paper.'],
            ['type' => 'improved', 'module' => 'Documents', 'text' => 'Document Requests page redesigned: period bar, one summary strip, status tabs with counts, removable filter chips, shorter rows and a phone-friendly card view.'],
            ['type' => 'improved', 'module' => 'Documents', 'text' => '“Ready for release” now has its own color, so it no longer looks like “Pending”.'],
            // Inventory
            ['type' => 'new', 'module' => 'Inventory', 'text' => 'Reservation calendar for items like the ambulance, covered court or service vehicle, with buffer days and protection against double booking.'],
            ['type' => 'new', 'module' => 'Inventory', 'text' => '“Use for medicine” on categories: only items in these categories can be given at a Health check-up.'],
            // Events
            ['type' => 'new', 'module' => 'Events', 'text' => 'Event eligibility: age range, men or women only, groups (senior, PWD, solo parent, voter) and tags — enforced at check-in, bulk add and the raffle.'],
            // Roles
            ['type' => 'new', 'module' => 'Roles', 'text' => 'New “Fees” permission for Documents: decides who sees the Fee Summary and fees-collected figures.'],
            ['type' => 'improved', 'module' => 'Roles', 'text' => 'Inventory permissions split per area (items, categories, releases, rentals, schedule).'],
            ['type' => 'improved', 'module' => 'Roles', 'text' => 'Citizen permissions split: approve, tag, demographics, Barangay IDs, birthdays and more, each set separately.'],
            ['type' => 'improved', 'module' => 'Roles', 'text' => 'Health records are private: the Viewer role cannot see them, and only roles with “Dispense” can give medicines from stock.'],
            // Settings
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Version & Updates page (this page) listing what is new in each version.'],
            ['type' => 'improved', 'module' => 'Settings', 'text' => 'Print Paper now also covers the Document Fee Summary.'],
            // Citizens
            ['type' => 'fixed', 'module' => 'Citizens', 'text' => 'Broken profile photos: links to photo files that were missing on the server were cleared (the links were backed up). Citizens without a photo show their initials.'],
        ],
    ],

    [
        'version' => '2.3',
        'date'    => '2026-10-27',
        'title'   => 'Holds, walk-ins and the live raffle',
        'summary' => 'Citizen holds, walk-in document requests, voiding, official print paper, a two-screen raffle and optional family income classification.',
        'changes' => [
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Hold: block a citizen from being issued documents until the hold is lifted. A reason is required.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Walk-ins: issue documents to people who are not registered residents, asking only for the details the document prints.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Void a released document with a reason; it stays on record and is left out of fee totals.'],
            ['type' => 'new', 'module' => 'Documents', 'text' => 'Each document type has its own color on lists and the dashboard.'],
            ['type' => 'new', 'module' => 'Settings', 'text' => 'Print Paper: choose the letterhead (and version) for the blotter report and inventory release slip.'],
            ['type' => 'new', 'module' => 'Events', 'text' => 'Live raffle on two screens (projector Display + phone Controller), prize claiming, and draws limited to selected zones.'],
            ['type' => 'new', 'module' => 'Events', 'text' => 'Events can be limited to selected zones / addresses, and closed events can be reopened.'],
            ['type' => 'new', 'module' => 'Households', 'text' => 'Optional family income classification (Poor to Rich), switched on in Settings.'],
        ],
    ],

    [
        'version' => '2.2',
        'date'    => '2026-09-22',
        'title'   => 'Citizen archive and record clean-up',
        'summary' => 'Safer archiving and faster citizen and household searches.',
        'changes' => [
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Archive with a reason, and a separate record of deleted citizens.'],
            ['type' => 'new', 'module' => 'Citizens', 'text' => 'Verified date on citizen records.'],
            ['type' => 'improved', 'module' => 'Citizens', 'text' => 'Citizen details can now be searched and filtered on every field.'],
            ['type' => 'new', 'module' => 'Households', 'text' => 'Archive and restore households.'],
            ['type' => 'improved', 'module' => 'Households', 'text' => 'Faster family and household look-ups.'],
        ],
    ],

    [
        'version' => '2.1',
        'date'    => '2026-08-20',
        'title'   => 'Budget templates and rentals',
        'summary' => 'Chart of accounts and budget templates, plus borrowing and rental of barangay items.',
        'changes' => [
            ['type' => 'new', 'module' => 'Budget', 'text' => 'Chart of accounts, sub-programs, BBPF-02 fields on line items, and reusable budget templates.'],
            ['type' => 'new', 'module' => 'Inventory', 'text' => 'Rentals / borrowing: due dates, rental fee and deposit, partial returns and item condition.'],
        ],
    ],

    [
        'version' => '2.0',
        'date'    => '2026-08-18',
        'title'   => 'Ready for deployment',
        'summary' => 'Preparation for the live server.',
        'changes' => [
            ['type' => 'improved', 'module' => 'System', 'text' => 'Uploaded files are served correctly on the live server.'],
            ['type' => 'fixed', 'module' => 'Login', 'text' => 'The login form no longer shows demo credentials.'],
            ['type' => 'fixed', 'module' => 'Budget', 'text' => 'Cash advances page layout fixed.'],
        ],
    ],

    [
        'version' => '1.0',
        'date'    => '2026-07-15',
        'title'   => 'First release',
        'summary' => 'The base Barangay Smart System.',
        'changes' => [
            ['type' => 'new', 'module' => 'System', 'text' => 'Citizens, households, Barangay IDs, birthdays, blotter, documents & certificates, events & attendance, inventory, budget, users & roles, and activity logs.'],
        ],
    ],

];
