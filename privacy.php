<?php
require_once __DIR__ . '/backend/content.php';

// If you change what this notice says, also change PRIVACY_NOTICE_VERSION in backend/db.php.
// Each registration stores the version its team agreed to.
$page_title = 'Privacy Notice | SU_Hackathon 2.0';
$page_description = 'What personal data SU_Hackathon 2.0 collects, why it is needed, and how to withdraw consent under the DPDP Act, 2023.';

$email = htmlspecialchars($site['email']);
$email_link = '<a href="mailto:' . $email . '" class="font-semibold text-[#0B5EB8] underline [overflow-wrap:anywhere]">' . $email . '</a>';
$notice = [
    'What we collect' => [
        'Team leader: name, email address, mobile number and college.',
        'Team members: names and mobile numbers.',
        'Mentor: name, if you give one.',
        'Your idea: track, problem statement, any GitHub or LinkedIn links, and any document you upload.',
        'Payment: transaction ID, payment reference and payment screenshots. Screenshots can show your name, UPI ID or bank name, so crop out anything we don’t need.',
        'Technical: the IP address used to register or check your team roster.',
    ],
    'Why we use it' => [
        'To register your team and make sure nobody is entered twice.',
        'To check your payments.',
        'To review ideas, select teams and contact you about the event.',
        'To send registration updates by email and, only if you choose it, on WhatsApp.',
        'To judge projects and run the event on campus.',
        'To protect the registration form from spam and repeated attempts.',
    ],
    'Who can see it' => [
        'SU_Hackathon 2.0 organisers who have admin access.',
        'Event judges, who see the team name, college, registration ID, problem statement and code link of selected teams.',
        'Companies that host this website and its database, and deliver our email.',
        'WhatsApp (Meta) and facesoft.in, the service that sends our WhatsApp messages, only if you choose WhatsApp updates. Messages go to the leader’s mobile number and include the leader’s name, team name, registration ID and any balance due.',
        'Authorities, where the law requires it.',
    ],
    'How long we keep it' => [
        'We keep it only as long as we need it to run the event and meet legal or accounting duties. After that, we delete it.',
        'Your unfinished form, including uploaded files, is saved in your own browser until you submit it. On a shared computer, clear this site’s browsing data if you don’t finish.',
    ],
];
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>
<main id="main-content" tabindex="-1">
  <?php
  $banner_title = 'Privacy Notice';
  $banner_description = 'What we collect when you register for SU_Hackathon 2.0, why we need it, and the choices you have.';
  include __DIR__ . '/includes/page-header.php';
  ?>

  <section class="bg-white section-pad">
    <div class="container-main">
      <div class="max-w-2xl space-y-10 text-base text-[#52607A] leading-relaxed">
        <p>
          <?= htmlspecialchars($site['university']) ?>, Bhilwara runs SU_Hackathon 2.0 and is responsible for the personal data you give us.
          We ask for your consent under the Digital Personal Data Protection Act, 2023 (DPDP Act).
        </p>

        <?php foreach ($notice as $heading => $items): ?>
          <div>
            <h2 class="text-xl font-extrabold text-[#0E1A33]"><?= htmlspecialchars($heading) ?></h2>
            <ul class="mt-3 space-y-2 list-disc pl-5">
              <?php foreach ($items as $item): ?>
                <li><?= htmlspecialchars($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>

        <div>
          <h2 class="text-xl font-extrabold text-[#0E1A33]">Team members and under-18s</h2>
          <p class="mt-3">
            The team leader enters everyone’s details. Before registering, the leader must show this notice to each member and get their agreement.
            If a member is under 18, their parent or guardian must agree.
          </p>
        </div>

        <div id="your-choices">
          <h2 class="text-xl font-extrabold text-[#0E1A33]">Your choices</h2>
          <p class="mt-3">Email <?= $email_link ?> with your registration ID to:</p>
          <ul class="mt-3 space-y-2 list-disc pl-5">
            <li>see the personal data we hold about you</li>
            <li>correct, update or delete it</li>
            <li>withdraw your consent, or stop WhatsApp updates, at any time</li>
            <li>name someone to act for you if you die or can’t act yourself</li>
            <li>make a complaint about how we handled your data</li>
          </ul>
          <p class="mt-3">
            If you withdraw consent, we stop using your data and delete it unless the law says we must keep it. We can’t keep a team registered without its details.
            Withdrawing doesn’t affect what we did before you asked.
          </p>
          <p class="mt-3">If we don’t resolve your complaint, you can take it to the Data Protection Board of India.</p>
        </div>

        <p class="text-sm">Notice version: <?= htmlspecialchars(PRIVACY_NOTICE_VERSION) ?></p>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
