# SU_Hackathon 2.0

Website, registration, admin and judging for **SU_Hackathon 2.0** at Sangam University, Bhilwara (20–21 February 2027). It is one PHP and MySQL project with no framework, and the server does not need Node.

| Part | Address | Who uses it |
| --- | --- | --- |
| Public site | `/`, `/register`, `/confirm`, `/ps`, `/rules`, `/contact`, `/privacy` | Teams |
| Admin | `/admin` | Organisers |
| Judging panel | `/panel` | Judges |

**Contents:** [Run it locally](#run-it-locally) · [How it works](#how-it-works) · [Project structure](#project-structure) · [Settings](#settings) · [Database](#database) · [Admin](#admin) · [Judging](#judging) · [Email and WhatsApp](#email-and-whatsapp) · [Privacy](#privacy) · [Go live](#go-live) · [Update the live site](#update-the-live-site) · [Change the site](#change-the-site) · [Troubleshooting](#troubleshooting)

## Run it locally

You need PHP 8.1 or newer with `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `curl` and `openssl`, and a running MySQL or MariaDB server.

1. Copy `backend/.env.example` to `backend/.env`. Fill in the database login, and choose an admin email and password.
2. Start the site from the project folder:

   ```bash
   php -S localhost:8000 router.php
   ```

3. Open <http://localhost:8000>. The first visit creates the tables and the starting tracks.

## How it works

1. A team of 4–5 registers at `/register` and pays ₹500 by UPI. It uploads the payment screenshot and gets a registration ID such as `SUH-1A2B3C4D`.
2. An organiser checks the payment in **Admin → Teams** and marks the team as selected.
3. The team opens `/confirm`, enters its registration ID and pays the remaining ₹1,500. An organiser checks that payment too.
4. Judges sign in at `/panel` and score the selected teams.
5. **Admin → Judging** ranks the teams, themes and problems.

## Project structure

```text
├── index.php  register.php  confirm.php  ps.php
├── rules.php  contact.php  privacy.php
│                              Public pages, one file per address
├── admin.php                  Admin sign-in
├── admin/                     Admin pages
│   ├── dashboard.php          Teams: payments, selection, exports
│   ├── results.php            Judging: who leads, links to each page, exports
│   ├── ranking.php            Judging: every team, best first
│   ├── themes.php             Judging: themes ranked, and the teams in each
│   ├── problems.php           Judging: top team for each problem
│   ├── team.php               Judging: one team's scores and remarks
│   ├── judges.php             Judging: accounts and progress
│   ├── tasks.php              Judging: checklist tasks
│   ├── challenges.php         Tracks and problem statements
│   ├── messages.php           Email and WhatsApp setup and delivery
│   └── rate-limits.php        Blocked and recent attempts
├── panel.php                  Judge sign-in
├── panel/
│   └── score.php              The judging panel: teams, brief and score on one page
├── api/                       Form handlers, file viewer and downloads
├── database/
│   └── hackathon.sql          Every table, index and link, and the starting data
├── backend/                   Private code and settings, blocked from the web
│   ├── .env                   Your settings and passwords (not in Git)
│   ├── .env.example           Template for .env
│   ├── db.php                 Database connection
│   ├── schema.php             Creates and updates tables from hackathon.sql
│   ├── auth.php               Reads .env, checks the admin sign-in
│   ├── session.php            Sessions, form tokens and page addresses
│   ├── admin/                 Team, track, export and message-settings code
│   ├── judging/               Criteria, judges, scores, tasks, rankings, exports
│   ├── messages.php           Message queue, email and WhatsApp sending
│   ├── email-layout.php       The design shared by every email
│   ├── send-messages.php      Scheduled job that sends queued messages
│   ├── roster.php             Team member and phone number checks
│   ├── rate-limits.php        How many tries are allowed
│   ├── content.php            Event text, dates, schedule, prizes
│   ├── data.json              Rules and FAQs
│   └── vendor/phpmailer/      PHPMailer (LGPL-2.1)
├── includes/                  Public page layout
│   ├── admin/                 Admin layout and page pieces
│   └── panel/                 Judging panel layout and page pieces
├── sections/                  Homepage sections
├── assets/                    Images, fonts, icons, CSS and JavaScript
├── build/                     nginx.conf for the live server, CSS and image tools
├── .htaccess                  Routes and blocked folders for Apache
└── router.php                 The same for PHP's built-in server
```

## Settings

Everything private is in `backend/.env`. Never commit it or share it.

| Setting | Purpose |
| --- | --- |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database login |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Admin sign-in |
| `SITE_URL` | Website address used in messages |
| `MAIL_*` | Mail server, sender and sending limits |
| `WHATSAPP_*` | facesoft.in key, instance and sending limits |

Set the last three groups in **Admin → Messages**, which saves them here. Judge accounts are in the database, not in this file.

## Database

`database/hackathon.sql` is the only place the database is defined. The public site, Admin and the judging panel all use the same tables:

| Tables | Used for |
| --- | --- |
| `registrations` | Teams, members, payments, selection and consent |
| `tracks`, `problem_statements` | Tracks page, registration form, judging |
| `hj_judges`, `hj_scores` | Judge accounts and scores |
| `hj_tasks`, `hj_task_completions` | Judging checklist |
| `message_queue`, `job_runs` | Email and WhatsApp messages |
| `rate_limits` | Sign-in and form limits |
| `schema_info` | Which version of the SQL file the database matches |

- **New database:** open the site and it creates everything. If the database user may not create a database, create an empty one in your hosting panel first. You can also import the file in phpMyAdmin.
- **Existing database:** after the SQL file changes, the next visit adds missing tables, columns, indexes and links. It never deletes anything.
- **Changing the file:** keep one column or index per line. A changed or removed column is not applied automatically, so do that by hand after a backup.

## Admin

Sign in at `/admin`.

- **Teams:** check payments, select teams, open their files and message or call them. Exports contain only the teams currently shown, so clear the filters to export everyone.
- **Judging:** who leads, rankings by team, theme and problem, judges and tasks. See [Judging](#judging).
- **Tracks:** add and edit tracks and problem statements. A problem is public only when it and its track are both published. Codes cannot change after you add them. Teams that already registered keep the names they chose.
- **Messages:** set up email and WhatsApp, send a test, see what failed and retry it.
- **Limits:** see recent attempts by network. **Allow again** lifts a block early.

| Activity | Limit per network |
| --- | --- |
| Registration | 5 in 10 minutes |
| Team member check | 30 in 10 minutes |
| Admin or judge sign-in | 10 wrong tries in 10 minutes |

Exports contain names and phone numbers. Store them safely and delete them when you no longer need them.

## Judging

1. Add each judge in **Admin → Judging → Judges** and give them their password yourself. Passwords are stored hashed, so nobody can look them up later. You can set a new one.
2. Judges sign in at `/panel`. They see teams that are selected and have their first payment verified.
3. The panel is one page. A wide screen shows the team list, the team's problem and the score side by side, with dividers you can drag. A tablet shows the list beside the team, and a phone shows one at a time. Judges can search by team name, registration ID, college or problem, and filter and sort the list. Previous, next and submitting a score all follow that list.
4. They score each team, then save a draft or submit. Only submitted scores count. A judge can reopen a score, and it stops counting until it is submitted again.
5. **Admin → Judging** shows the top team, top theme and top team in each category. From there, **Team ranking**, **Themes** and **Problems** each open on their own page. Select a theme or problem to rank its teams, or a team to see its judges' scores and remarks. You can download the rankings, or one sheet per judge.

| Ranking | How it is worked out |
| --- | --- |
| Team | Average of its submitted scores |
| Problem | The score of its top team. Problems are listed by code |
| Theme | Average of its scored teams. Teams without a score are left out |

Equal averages share a rank.

| Criterion | Points |
| --- | --- |
| Problem understanding | 10 |
| Innovation and creativity | 20 |
| Technical implementation | 20 |
| Practical feasibility | 15 |
| Interface and design | 10 |
| Impact and usefulness | 10 |
| Presentation and demo | 10 |
| Answers to questions | 5 |
| **Total** | **100** |

**Tasks** are an optional checklist for every team, one problem or one team. They do not change scores. Turning off a judge blocks their sign-in, but the scores they submitted still count.

The criteria are in `backend/judging/judging.php`. Do not change them once scoring has started.

## Email and WhatsApp

A message is queued when a team registers, when it is selected, and when it completes registration by submitting the balance payment. WhatsApp is used only for leaders who opted in. The selection message waits 5 minutes, so undoing a wrong click cancels it.

**Setup:** fill in **Admin → Messages** and send a test. PHP must be able to write to `backend/` and `backend/.env`. Teams that register before a channel is set up get no message on it.

**Attack protection:** registration messages are held, not sent, when more than 20 teams register within 10 minutes or one email address is already on 2 other teams. Release them in **Admin → Messages**. Before a registration rush, raise the first limit with `MESSAGE_BURST_LIMIT` in `backend/.env`.

**Scheduled job:** copy the command shown in **Admin → Messages** into your hosting panel's Cron page and run it every minute. Without it, messages are sent only when someone registers or an organiser opens Teams or Messages.

**Email:** send from a mailbox on your own domain, and add the SPF, DKIM and DMARC records your mail provider gives you. Without them, messages are likely to land in spam.

**WhatsApp:** messages go through facesoft.in, which sends from a number linked with WhatsApp Web. WhatsApp does not officially support this and can ban the number, so use a separate one. The defaults, 2 messages a minute and 100 a day, lower the risk but do not remove it.

**Failures:** temporary problems are retried after 5 minutes, 30 minutes, 2 hours and 12 hours. Permanent ones, such as a wrong address, wait for you to select Retry. "Sent" means the mail server or facesoft.in accepted the message, not that it arrived. If WhatsApp messages arrive but show as "Unrecognised reply", add words from that reply under Success words.

The message text is in `backend/messages.php`, and the email design is in `backend/email-layout.php`.

## Privacy

- Registration needs a separate consent tick for the privacy notice (DPDP Act). It always starts empty, and the server refuses a registration without it.
- Each team's consent time and notice version are stored and appear in Admin and the team CSV.
- When you change `privacy.php`, also change `PRIVACY_NOTICE_VERSION` in `backend/db.php`.

## Go live

The live server runs nginx with aaPanel and PHP 8.4. nginx ignores `.htaccess`.

1. Point the domain at the server and turn on HTTPS.
2. Upload the project. Leave out `.git/`, `.claude/`, `.agents/`, `node_modules/` and your local `backend/.env`.
3. Create `backend/.env` on the server from `backend/.env.example`, with a strong admin password.
4. Copy the rules from `build/nginx.conf` into the site's config. Keep the SSL lines aaPanel added, then reload nginx. On Apache, `.htaccess` already does this.
5. Open the site once to create the tables.
6. Check that `/backend/.env` and `/database/hackathon.sql` do **not** open in a browser.
7. Sign in to `/admin`, set up **Messages**, add the scheduled job and add the judges.
8. Register a test team and take it through payment, selection and scoring.

## Update the live site

1. Back up the database and the server's `backend/.env`.
2. Upload the changed files. Never overwrite `backend/.env` on the server.
3. If `build/nginx.conf` changed, copy the new rules and reload nginx.
4. Open the site once so the database is updated, then check **Admin → Teams**.

## Change the site

| To change | Edit |
| --- | --- |
| Dates, prizes, schedule, contact details, social links | `backend/content.php` |
| Rules and FAQs | `backend/data.json` |
| Tracks and problem statements | **Admin → Tracks** |
| Fees | The two amounts in `backend/db.php`, the amounts written in the page text, and the fee columns' defaults in the database |
| Homepage sections | `sections/`, in the order set by `$home_sections` in `index.php` |
| Payment QR code | `assets/img/payment-qr.jpeg` |
| Admin and judging panel design | `assets/css/admin.css`, `assets/js/admin.js` |
| Calendar download | `assets/schedule.ics` |

**Text:** type plainly in `content.php`, `data.json` and Admin. `includes/typeset.php` adds curly quotes, dashes and no-break spaces when the page is shown.

**CSS and photos:** the results are part of the project, so run these on your own computer only after a change:

```bash
npm install
npm run build:css      # after using a new Tailwind class in a public page
npm run build:images   # after adding or replacing a photo
```

**New page:** add its address to `router.php`, `.htaccess` and `build/nginx.conf`. For an admin or panel page, also add it to `$base` in `backend/session.php`.

**Icons:** [Pikaicons](https://icon.pikaicons.com/) free set (MIT). Public pages use `includes/icons.php`; Admin and the judging panel use `assets/icons/pika.svg`.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| Tracks are missing, or Admin says the database is unavailable | The `DB_*` settings, and that MySQL is running |
| `/panel` or an admin page shows 404 | The server's nginx rules are older than `build/nginx.conf` |
| No teams in the judging panel | The team needs a verified first payment **and** selection |
| Sign-in says to try again later | Wait 10 minutes, or use **Admin → Limits → Allow again** |
| Message settings do not save | PHP cannot write to `backend/.env` |
| Messages stay queued | The scheduled job is not running, or the daily limit is reached |
| `Database: could not add ...` in the PHP error log | Old rows break a rule for an index or link. The site still works |
