<?php
require_once __DIR__ . '/backend/content.php';

$uses_alpine = true;
$page_title = 'Confirm Team & Pay Pending Fee | SU_Hackathon 2.0';
$page_description = 'Pay the remaining registration fee after idea selection, update team details if needed, and confirm your spot.';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';

$upi_id = '9928271130-1@ax';
$qr_src = 'assets/img/payment-qr.jpeg';
$initial_ref = trim((string)($_GET['ref'] ?? ''));
?>
<main id="main-content" tabindex="-1">
  <?php
  $banner_title = 'Pending Fee & Confirmation.';
  $banner_description = 'Once your idea is selected, you can update your contact details or team members (4–5), pay the pending fee, and lock your final submission.';
  include __DIR__ . '/includes/page-header.php';
  ?>

  <section class="bg-white section-pad">
    <div class="container-main max-w-3xl">
      <div
        x-data="{
          publicRef: <?= htmlspecialchars(json_encode($initial_ref), ENT_QUOTES) ?>,
          lookingUp: false,
          lookupError: '',
          team: null,
          leaderEmail: '',
          leaderPhone: '',
          memberCount: 4,
          members: [
            { name: '', phone: '' },
            { name: '', phone: '' },
            { name: '', phone: '' },
            { name: '', phone: '' },
            { name: '', phone: '' }
          ],
          finalTxnId: '',
          previewUrl: '',
          shotFile: null,
          confirmTerms: false,
          copiedUpi: false,
          submitting: false,
          _isSubmittingLock: false,
          statusType: '',
          statusMsg: '',
          errors: {},
          init() {
            if (this.publicRef) {
              this.lookupTeam();
            }
          },
          isLocked() {
            if (!this.team) return false;
            return Number(this.team.final_submission_locked) === 1
              || Number(this.team.final_payment_done) === 1
              || this.team.payment_status === 'final_submitted'
              || this.team.payment_status === 'completed';
          },
          hydrateForm(t) {
            this.team = t;
            this.errors = {};
            this.leaderEmail = t.leader_email || '';
            this.leaderPhone = t.leader_phone || '';
            const mc = Number(t.member_index || 4);
            this.memberCount = (mc >= 4 && mc <= 5) ? mc : 4;
            for (let i = 1; i <= 5; i++) {
              this.members[i - 1] = {
                name: t['a' + i + '_name'] || '',
                phone: t['a' + i + '_phone'] || ''
              };
            }
          },
          copyUpi() {
            if (navigator.clipboard && navigator.clipboard.writeText) {
              navigator.clipboard.writeText('<?= htmlspecialchars($upi_id, ENT_QUOTES) ?>').then(() => {
                this.copiedUpi = true;
                setTimeout(() => { this.copiedUpi = false; }, 1800);
              }).catch(() => {});
            }
          },
          formatSize(bytes) {
            if (!bytes) return '';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
          },
          handleFile(e) {
            delete this.errors.final_payment_screenshot;
            const file = e.target.files[0];
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            if (!file) { this.previewUrl = ''; this.shotFile = null; return; }
            if (file.size > 5 * 1024 * 1024) {
              e.target.value = '';
              this.previewUrl = '';
              this.shotFile = null;
              this.errors.final_payment_screenshot = 'File size must be 5 MB or less.';
              return;
            }
            this.shotFile = { name: file.name, size: this.formatSize(file.size) };
            this.previewUrl = URL.createObjectURL(file);
          },
          removeFile() {
            const input = document.getElementById('final_payment_screenshot');
            if (input) input.value = '';
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = '';
            this.shotFile = null;
          },
          async lookupTeam() {
            this.lookupError = '';
            this.statusMsg = '';
            const ref = (this.publicRef || '').trim();
            if (!ref) {
              this.lookupError = 'Please enter your Public Registration ID.';
              return;
            }
            this.lookingUp = true;
            try {
              const res = await fetch('api/pending_payment?ref=' + encodeURIComponent(ref));
              const data = await res.json();
              if (data.ok) {
                this.hydrateForm(data.team);
              } else {
                this.team = null;
                this.lookupError = data.error || 'Could not find registration.';
              }
            } catch (err) {
              this.lookupError = 'Could not reach server. Please try again.';
            } finally {
              this.lookingUp = false;
            }
          },
          clearPhoneError(field) {
            if (!this.errors[field]) return;
            delete this.errors[field];
            if (!Object.keys(this.errors).some(key => key.endsWith('_phone'))) this.statusMsg = '';
          },
          async submitPending(e) {
            if (this._isSubmittingLock || this.submitting || this.isLocked()) return;
            this._isSubmittingLock = true;
            try {
              const errs = {};
              if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((this.leaderEmail || '').trim())) {
                errs.leader_email = 'Please enter a valid leader email.';
              }
              if (!/^\d{10}$/.test((this.leaderPhone || '').replace(/\D/g, ''))) {
                errs.leader_phone = 'Leader Phone must be a valid 10-digit mobile number.';
              }
              if (![4, 5].includes(this.memberCount)) {
                errs.member_index = 'Select 4 or 5 members.';
              } else {
                const owners = new Map();
                for (let i = 1; i <= this.memberCount; i++) {
                  const m = this.members[i - 1];
                  if (!m.name.trim()) errs['a' + i + '_name'] = 'Member ' + i + ' name is required.';
                  const phone = (m.phone || '').trim();
                  if (!/^\d{10}$/.test(phone)) {
                    errs['a' + i + '_phone'] = 'Member ' + i + ' phone must be a valid 10-digit mobile number.';
                  } else if (owners.has(phone)) {
                    errs['a' + i + '_phone'] = 'Member ' + owners.get(phone) + ' already uses this number. Enter a different mobile number.';
                  } else {
                    owners.set(phone, i);
                  }
                }
              }
              if (!/^[A-Za-z0-9_-]{12,35}$/.test((this.finalTxnId || '').trim())) {
                errs.final_transaction_id = 'UPI / Transaction ID must be 12 to 35 characters.';
              }
              const f = document.getElementById('final_payment_screenshot');
              if (!f || !f.files || f.files.length === 0) {
                errs.final_payment_screenshot = 'Please upload your pending payment screenshot.';
              }
              if (!this.confirmTerms) {
                errs.confirm_terms = 'Please confirm the declaration before submitting.';
              }
              this.errors = errs;
              if (Object.keys(errs).length > 0) return;

              this.submitting = true;
              this.statusType = '';
              this.statusMsg = '';
              const fd = new FormData(e.target);
              const res = await fetch('api/pending_payment', { method: 'POST', body: fd });
              const data = await res.json();
              if (data.ok) {
                this.statusType = 'success';
                this.statusMsg = data.message;
                await this.lookupTeam();
                this.removeFile();
              } else {
                this.statusType = 'error';
                this.statusMsg = data.error || 'Submission failed.';
                if (res.status === 409 && data.field_errors) {
                  this.errors = data.field_errors;
                  const first = Object.keys(this.errors)[0];
                  this.$nextTick(() => {
                    const field = document.getElementById('edit_' + first);
                    field?.scrollIntoView({ block: 'center' });
                    field?.focus({ preventScroll: true });
                  });
                }
              }
            } catch (err) {
              this.statusType = 'error';
              this.statusMsg = 'Could not reach server. Please try again.';
            } finally {
              this.submitting = false;
              this._isSubmittingLock = false;
            }
          }
        }"
        class="space-y-6"
      >
        <!-- Lookup by Public Registration ID -->
        <div class="rounded-2xl bg-white border border-slate-200 shadow-[0_12px_36px_-12px_rgba(14,26,51,0.08)] p-4 sm:p-8">
          <h2 class="text-lg sm:text-xl font-extrabold text-[#0E1A33]">Find Your Registration</h2>
          <p class="mt-1 text-xs sm:text-sm text-[#52607A]">Enter the Public Registration ID you got after registering to check your status and pay the pending fee.</p>

          <form @submit.prevent="lookupTeam()" class="mt-5 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1">
              <label for="lookup_ref" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                Public Registration ID <span class="text-red-600">*</span>
              </label>
              <input
                id="lookup_ref" type="text" x-model="publicRef" placeholder="e.g. SUH-A1B2C3D4"
                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-200 font-mono text-base sm:text-sm text-[#0E1A33] focus:outline-none focus:border-[#0B5EB8]"
              >
            </div>
            <button
              type="submit"
              :disabled="lookingUp"
              class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-bold transition-colors cursor-pointer disabled:opacity-60"
              x-text="lookingUp ? 'Loading…' : 'Open Form'"
            >Open Form</button>
          </form>

          <p x-show="lookupError" x-text="lookupError" x-cloak class="mt-3 text-xs font-medium text-red-600"></p>
        </div>

        <!-- Team Summary & Editable / Locked View -->
        <template x-if="team">
          <div class="rounded-2xl bg-white border border-slate-200 shadow-[0_12px_36px_-12px_rgba(14,26,51,0.08)] p-4 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-slate-100">
              <div>
                <p class="font-mono text-xs font-bold text-[#0B5EB8]" x-text="team.public_id + ' · ' + team.theme"></p>
                <h3 class="mt-1 text-xl font-extrabold text-[#0E1A33]" x-text="team.team_name"></h3>
                <p class="text-xs text-[#52607A]" x-text="team.college + ' · ' + team.ps_no + ' – ' + team.ps_name"></p>
              </div>
              <div class="flex flex-wrap gap-2">
                <span
                  class="px-3 py-1 rounded-lg text-xs font-bold"
                  :class="Number(team.is_selected) ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'"
                  x-text="Number(team.is_selected) ? 'Idea Selected' : 'Idea Under Review'"
                ></span>
                <span
                  class="px-3 py-1 rounded-lg text-xs font-bold"
                  :class="Number(team.is_confirmed) ? 'bg-[#0B5EB8]/10 text-[#0B5EB8] border border-[#0B5EB8]/20' : 'bg-slate-100 text-[#64748B]'"
                  x-text="Number(team.is_confirmed) ? 'Team Confirmed' : 'Awaiting Confirmation'"
                ></span>
              </div>
            </div>

            <!-- Fee Breakdown -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4">
              <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#64748B]">Initial Paid</p>
                <p class="mt-0.5 text-base font-extrabold text-[#0E1A33] tabular-nums" x-text="'₹' + Number(team.initial_amount_paid).toLocaleString('en-IN')"></p>
              </div>
              <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#64748B]">Pending Amount</p>
                <p class="mt-0.5 text-base font-extrabold text-[#0B5EB8] tabular-nums" x-text="Number(team.final_payment_done) ? '₹0 (Verified)' : '₹' + Number(team.pending_amount).toLocaleString('en-IN')"></p>
              </div>
              <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#64748B]">Total Team Fee</p>
                <p class="mt-0.5 text-base font-extrabold text-[#0E1A33] tabular-nums" x-text="'₹' + Number(team.total_amount).toLocaleString('en-IN')"></p>
              </div>
            </div>

            <div
              x-show="statusMsg !== ''"
              x-cloak
              class="p-4 rounded-xl text-sm font-semibold border"
              :class="statusType === 'success' ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : 'bg-red-50 text-red-900 border-red-200'"
              x-text="statusMsg"
            ></div>

            <template x-if="!Number(team.is_selected)">
              <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900">
                Your idea is still under review. Once your team is selected, you can update your details and pay the remaining fee here.
              </div>
            </template>

            <!-- READ-ONLY LOCKED VIEW (after submission) -->
            <template x-if="Number(team.is_selected) && isLocked()">
              <div class="space-y-5">
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm font-semibold text-emerald-900">
                  Final submission is locked (read-only). No further edits are allowed.
                  <span x-show="Number(team.final_payment_done)" class="block mt-1 font-normal">Pending fee has been verified.</span>
                  <span x-show="!Number(team.final_payment_done)" class="block mt-1 font-normal">Your pending payment receipt is under admin verification.</span>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-5 space-y-4">
                  <h4 class="text-sm font-extrabold text-[#0E1A33]">Submitted Contact &amp; Payment Details</h4>
                  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                      <p class="text-[#64748B]">Leader Email</p>
                      <p class="mt-0.5 font-bold text-[#0E1A33]" x-text="team.leader_email"></p>
                    </div>
                    <div>
                      <p class="text-[#64748B]">Leader Phone</p>
                      <p class="mt-0.5 font-mono font-bold text-[#0E1A33]" x-text="team.leader_phone"></p>
                    </div>
                    <div>
                      <p class="text-[#64748B]">Pending UPI / Transaction ID</p>
                      <p class="mt-0.5 font-mono font-bold text-[#0E1A33]" x-text="team.final_transaction_id || '-'"></p>
                    </div>
                  </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-5 space-y-3">
                  <h4 class="text-sm font-extrabold text-[#0E1A33]" x-text="'Submitted Team Members (' + team.member_index + ')'"></h4>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <template x-for="idx in Number(team.member_index)" :key="idx">
                      <div class="rounded-xl bg-white border border-slate-200 px-3.5 py-2.5 text-xs">
                        <p class="font-mono text-[10px] font-bold text-[#0B5EB8]" x-text="'Member 0' + idx"></p>
                        <p class="mt-0.5 font-bold text-[#0E1A33]" x-text="team['a' + idx + '_name']"></p>
                        <p class="font-mono text-[#52607A]" x-text="team['a' + idx + '_phone']"></p>
                      </div>
                    </template>
                  </div>
                </div>
              </div>
            </template>

            <!-- EDITABLE ONE-TIME SUBMISSION FORM (before lock) -->
            <template x-if="Number(team.is_selected) && !isLocked()">
              <form @submit.prevent="submitPending($event)" class="space-y-6" enctype="multipart/form-data">
                <input type="hidden" name="public_id" :value="team.public_id">

                <!-- Editable Contact Details -->
                <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-5 space-y-4">
                  <div>
                    <h4 class="text-sm font-extrabold text-[#0E1A33]">Update Contact Details</h4>
                    <p class="text-xs text-[#52607A]">Team name, college, track, and problem statement cannot be changed. You can update your contact details and team roster once before submitting.</p>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                      <label for="edit_leader_email" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                        Leader Email <span class="text-red-600">*</span>
                      </label>
                      <input
                        id="edit_leader_email" name="leader_email" type="email" required maxlength="190"
                        placeholder="leader@example.com" autocomplete="email"
                        x-model="leaderEmail"
                        @input="delete errors.leader_email"
                        :class="errors.leader_email ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border bg-white text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                      >
                      <p x-show="errors.leader_email" x-text="errors.leader_email" class="mt-1 text-xs font-medium text-red-600"></p>
                    </div>
                    <div>
                      <label for="edit_leader_phone" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                        Leader Phone (10 digits) <span class="text-red-600">*</span>
                      </label>
                      <input
                        id="edit_leader_phone" name="leader_phone" type="tel" required minlength="10" maxlength="10" inputmode="numeric"
                        placeholder="10-digit number" autocomplete="tel-national"
                        x-model="leaderPhone"
                        @input="leaderPhone = leaderPhone.replace(/\D/g, '').slice(0, 10); clearPhoneError('leader_phone')"
                        :aria-invalid="!!errors.leader_phone" aria-describedby="edit_leader_phone-error"
                        :class="errors.leader_phone ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border bg-white text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                      >
                      <p id="edit_leader_phone-error" x-show="errors.leader_phone" x-text="errors.leader_phone" class="mt-1 text-xs font-medium text-red-600"></p>
                    </div>
                  </div>
                </div>

                <!-- Editable Team Members (Min 4, Max 5) -->
                <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-5 space-y-4">
                  <div class="flex flex-wrap items-center justify-between gap-3">
                    <h4 class="text-sm font-extrabold text-[#0E1A33]">Team roster (4–5&nbsp;members including the leader)</h4>
                    <select name="member_index" required aria-label="Total members" @change="delete errors.member_index" x-model.number="memberCount" class="shrink-0 min-h-[44px] px-3 py-1 rounded-xl border border-slate-200 text-xs font-bold text-[#0E1A33] bg-white">
                      <option value="4">4 Members</option>
                      <option value="5">5 Members</option>
                    </select>
                  </div>
                  <p x-show="errors.member_index" x-text="errors.member_index" role="alert" class="text-sm text-red-600"></p>
                  <div class="space-y-3">
                    <template x-for="idx in [1, 2, 3, 4, 5]" :key="idx">
                      <div x-show="memberCount >= idx" class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-white border border-slate-200 p-3.5">
                        <div>
                          <label :for="'edit_a' + idx + '_name'" class="block text-xs font-semibold text-[#0E1A33] mb-1">
                            Member <span x-text="idx"></span> Name <span class="text-red-600">*</span>
                          </label>
                          <input
                            :id="'edit_a' + idx + '_name'" :name="'a' + idx + '_name'" type="text" maxlength="150" placeholder="Full name"
                            :disabled="idx > memberCount" :required="idx <= memberCount"
                            x-model="members[idx - 1].name"
                            @input="delete errors['a' + idx + '_name']"
                            :class="errors['a' + idx + '_name'] ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                          >
                          <p x-show="errors['a' + idx + '_name']" x-text="errors['a' + idx + '_name']" class="mt-1 text-xs font-medium text-red-600"></p>
                        </div>
                        <div>
                          <label :for="'edit_a' + idx + '_phone'" class="block text-xs font-semibold text-[#0E1A33] mb-1">
                            Member <span x-text="idx"></span> Phone <span class="text-red-600">*</span>
                          </label>
                          <input
                            :id="'edit_a' + idx + '_phone'" :name="'a' + idx + '_phone'" type="tel" minlength="10" maxlength="10" inputmode="numeric" placeholder="10-digit number"
                            :disabled="idx > memberCount" :required="idx <= memberCount"
                            x-model="members[idx - 1].phone"
                            @input="members[idx - 1].phone = members[idx - 1].phone.replace(/\D/g, '').slice(0, 10); clearPhoneError('a' + idx + '_phone')"
                            :aria-invalid="!!errors['a' + idx + '_phone']" :aria-describedby="'edit_a' + idx + '_phone-error'"
                            :class="errors['a' + idx + '_phone'] ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                          >
                          <p :id="'edit_a' + idx + '_phone-error'" x-show="errors['a' + idx + '_phone']" x-text="errors['a' + idx + '_phone']" class="mt-1 text-xs font-medium text-red-600"></p>
                        </div>
                      </div>
                    </template>
                  </div>
                </div>

                <!-- QR Card -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-col sm:flex-row items-center gap-5">
                  <div class="w-40 h-40 rounded-xl border border-slate-200 bg-white p-2 flex items-center justify-center shrink-0">
                    <img src="<?= htmlspecialchars($qr_src, ENT_QUOTES) ?>" alt="UPI Payment QR Code" width="575" height="583" loading="lazy" class="w-full h-full object-contain rounded-lg">
                  </div>
                  <div class="flex-1 text-center sm:text-left">
                    <span class="inline-block px-2.5 py-1 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider">
                      Scan &amp; Pay · Pending Fee
                    </span>
                    <h4 class="mt-2 text-base font-extrabold text-[#0E1A33]" x-text="'Pay Pending ₹' + Number(team.pending_amount).toLocaleString('en-IN')"></h4>
                    <p class="mt-1 text-xs sm:text-sm text-[#52607A]">Scan with any UPI app, then enter your 12–35&nbsp;character transaction ID and upload the receipt below.</p>
                    <div class="mt-3 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2">
                      <span class="text-xs font-semibold text-[#64748B]">UPI ID:</span>
                      <code class="text-xs font-bold text-[#0E1A33] select-all"><?= htmlspecialchars($upi_id) ?></code>
                      <button type="button" @click="copyUpi()" class="ml-1 min-h-[44px] px-4 rounded-lg bg-white border border-slate-200 hover:border-[#0B5EB8] text-xs font-bold text-[#0B5EB8] cursor-pointer" x-text="copiedUpi ? 'Copied!' : 'Copy'">Copy</button>
                    </div>
                  </div>
                </div>

                <div>
                  <label for="final_transaction_id" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                    Pending Payment UPI / Transaction ID <span class="text-red-600">*</span>
                  </label>
                  <input
                    id="final_transaction_id" name="final_transaction_id" type="text" required minlength="12" maxlength="35"
                    x-model="finalTxnId"
                    @input="finalTxnId = finalTxnId.replace(/[^A-Za-z0-9_-]/g, '').slice(0, 35); delete errors.final_transaction_id"
                    placeholder="e.g. 412345678901"
                    :class="errors.final_transaction_id ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                  >
                  <p x-show="errors.final_transaction_id" x-text="errors.final_transaction_id" class="mt-1.5 text-xs font-medium text-red-600"></p>
                </div>

                <div>
                  <label for="final_payment_screenshot" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                    Pending Payment Screenshot (JPG / PNG / WEBP, Max 5&nbsp;MB) <span class="text-red-600">*</span>
                  </label>
                  <div
                    x-show="!previewUrl"
                    :class="errors.final_payment_screenshot ? 'border-red-500 bg-red-50/40 ring-2 ring-red-500/20' : 'border-slate-300 bg-[#F8FAFC] hover:border-[#0B5EB8]'"
                    class="relative rounded-2xl border-2 border-dashed p-6 text-center transition-colors"
                  >
                    <input
                      id="final_payment_screenshot" name="final_payment_screenshot" type="file"
                      accept="image/jpeg,image/png,image/webp"
                      @change="handleFile($event)"
                      class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                    >
                    <p class="text-sm font-bold text-[#0E1A33]">Click to upload or drag &amp; drop pending payment screenshot</p>
                    <p class="mt-1 text-xs text-[#64748B]">JPG, PNG or WEBP · Max 5&nbsp;MB</p>
                  </div>

                  <div x-show="previewUrl" x-cloak class="rounded-2xl border border-slate-200 bg-[#F8FAFC] overflow-hidden">
                    <div class="p-4 flex items-center justify-center bg-slate-100/70">
                      <img :src="previewUrl" alt="Pending payment screenshot preview" class="max-h-64 w-auto rounded-xl border border-slate-200 bg-white object-contain shadow-sm">
                    </div>
                    <div class="px-4 py-3 bg-white border-t border-slate-200 flex items-center justify-between gap-3">
                      <div class="min-w-0">
                        <p class="text-sm font-bold text-[#0E1A33] truncate" x-text="shotFile?.name"></p>
                        <p class="text-xs text-[#64748B]" x-text="shotFile?.size"></p>
                      </div>
                      <button type="button" @click="removeFile()" class="min-h-[44px] px-4 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-600 cursor-pointer">Remove</button>
                    </div>
                  </div>
                  <p x-show="errors.final_payment_screenshot" x-text="errors.final_payment_screenshot" class="mt-1.5 text-xs font-medium text-red-600"></p>
                </div>

                <div>
                  <label
                    for="confirm_final_terms"
                    :class="errors.confirm_terms ? 'border-red-500 bg-red-50/40 ring-2 ring-red-500/20' : 'border-slate-200 bg-[#F8FAFC]'"
                    class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer"
                  >
                    <input
                      id="confirm_final_terms" name="confirm_terms" type="checkbox" value="1"
                      x-model="confirmTerms"
                      @change="delete errors.confirm_terms"
                      class="mt-0.5 w-5 h-5 rounded border-slate-300 text-[#0B5EB8] focus:ring-[#0B5EB8] shrink-0 cursor-pointer"
                    >
                    <span class="text-xs sm:text-sm text-[#0E1A33] leading-relaxed">
                      I confirm the updated team members, contact details, and pending payment are accurate. Once submitted, this form will be locked for viewing only. <span class="text-red-600 font-bold">*</span>
                    </span>
                  </label>
                  <p x-show="errors.confirm_terms" x-text="errors.confirm_terms" class="mt-1.5 text-xs font-medium text-red-600"></p>
                </div>

                <button
                  type="submit"
                  :disabled="submitting"
                  class="inline-flex items-center justify-center min-h-[46px] px-7 py-3 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-bold shadow-sm disabled:opacity-60 cursor-pointer"
                  x-text="submitting ? 'Submitting…' : 'Submit Pending Payment & Lock Details'"
                >Submit Pending Payment &amp; Lock Details</button>
              </form>
            </template>
          </div>
        </template>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
