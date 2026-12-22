<?php
require_once __DIR__ . '/backend/content.php';
require_once __DIR__ . '/backend/messages.php';

$uses_alpine = true;
$page_title = 'Register Team | SU_Hackathon 2.0';
$page_description = 'Register your team for SU_Hackathon 2.0 at Sangam University, Bhilwara (Feb 20–21, 2027).';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>
<main id="main-content" tabindex="-1">
  <?php
  $banner_title = 'Team Registration.';
  $banner_description = 'Enter your team details, pick a track, and upload your ₹500 initial fee receipt (non-refundable). You only pay the remaining ₹1,500 if your idea is selected.';
  include __DIR__ . '/includes/page-header.php';
  ?>

  <!-- 4-Step Registration Form -->
  <section class="bg-white section-pad">
    <div class="container-main max-w-4xl">
      <div class="text-center max-w-2xl mx-auto mb-10 js-reveal">
        <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#0B5EB8]">
          Team Registration
        </p>
        <h2 class="h2 mt-2.5">Register your team in 4&nbsp;steps.</h2>
        <p class="mt-2.5 text-sm sm:text-base text-[#52607A] leading-relaxed">
          Have your team roster (4–5&nbsp;members including the leader) and ₹500 UPI payment screenshot ready. Your progress saves automatically in this browser.
        </p>
      </div>

      <div
        x-data="{
          step: 1,
          steps: ['Team Info', 'Problem & Idea', 'Team Roster', 'Fee & Receipt'],
          memberCount: 4,
          selectedCategory: '',
          selectedTheme: '',
          previewUrl: '',
          paymentFile: null,
          solutionPreviewUrl: '',
          solutionFile: null,
          solutionIsPdf: false,
          dragPayment: false,
          dragSolution: false,
          copiedUpi: false,
          confirmTerms: false,
          privacyConsent: false,
          hasDraft: false,
          DRAFT_KEY: 'su_hackathon_reg_draft_v1',
          DRAFT_FIELDS: [
            'team_name', 'college', 'leader_name', 'leader_email', 'leader_phone', 'mentor_name',
            'ps_no', 'ps_name', 'github', 'linkedin',
            'a2_name', 'a2_phone', 'a3_name', 'a3_phone', 'a4_name', 'a4_phone', 'a5_name', 'a5_phone',
            'transaction_id', 'payment_id'
          ],
          submitting: false,
          _isSubmittingLock: false,
          cooldownSeconds: 0,
          _cooldownTimer: null,
          RATE_KEY: 'su_hackathon_reg_rate_v1',
          init() {
            this.loadDraft();
            this.loadStoredFiles();
            this.initRateLimit();
            this.$watch('step', () => {
              if (this.step === 3) this.syncLeader();
              this.saveDraft();
            });
            this.$watch('memberCount', () => this.saveDraft());
            this.$watch('selectedCategory', () => this.saveDraft());
            this.$watch('selectedTheme', () => this.saveDraft());
          },
          syncLeader() {
            for (const field of ['name', 'phone']) {
              document.getElementById('a1_' + field).value = document.getElementById('leader_' + field).value.trim();
            }
          },
          startCooldown(sec) {
            const s = Math.max(0, Math.ceil(Number(sec) || 0));
            if (s <= 0) return;
            this.cooldownSeconds = s;
            if (this._cooldownTimer) clearInterval(this._cooldownTimer);
            this._cooldownTimer = setInterval(() => {
              if (this.cooldownSeconds > 1) {
                this.cooldownSeconds--;
              } else {
                this.cooldownSeconds = 0;
                clearInterval(this._cooldownTimer);
                this._cooldownTimer = null;
              }
            }, 1000);
          },
          initRateLimit() {
            try {
              const raw = localStorage.getItem(this.RATE_KEY);
              if (!raw) return;
              const state = JSON.parse(raw);
              const now = Date.now();
              if (state && state.blockedUntil && state.blockedUntil > now) {
                this.startCooldown((state.blockedUntil - now) / 1000);
              }
            } catch (e) {}
          },
          checkClientRateLimit() {
            try {
              const now = Date.now();
              const windowMs = 10 * 60 * 1000;
              const raw = localStorage.getItem(this.RATE_KEY);
              const state = raw ? JSON.parse(raw) : { attempts: [], blockedUntil: 0 };
              if (state.blockedUntil && state.blockedUntil > now) {
                const sec = Math.ceil((state.blockedUntil - now) / 1000);
                this.startCooldown(sec);
                this.statusType = 'error';
                this.statusMsg = 'Too many attempts. Please wait ' + sec + 's before trying again.';
                return false;
              }
              const recent = (state.attempts || []).filter((ts) => (now - ts) < windowMs);
              if (recent.length >= 5) {
                const blockedUntil = recent[0] + windowMs;
                const sec = Math.ceil((blockedUntil - now) / 1000);
                localStorage.setItem(this.RATE_KEY, JSON.stringify({ attempts: recent, blockedUntil }));
                this.startCooldown(sec);
                this.statusType = 'error';
                this.statusMsg = 'Too many registration attempts. Please wait ' + sec + 's and try again.';
                return false;
              }
              return true;
            } catch (e) {
              return true;
            }
          },
          recordClientAttempt(retryAfterSec = 30) {
            try {
              const now = Date.now();
              const windowMs = 10 * 60 * 1000;
              const raw = localStorage.getItem(this.RATE_KEY);
              const state = raw ? JSON.parse(raw) : { attempts: [], blockedUntil: 0 };
              const recent = (state.attempts || []).filter((ts) => (now - ts) < windowMs);
              recent.push(now);
              const blockedUntil = now + (retryAfterSec * 1000);
              localStorage.setItem(this.RATE_KEY, JSON.stringify({ attempts: recent, blockedUntil }));
              this.startCooldown(retryAfterSec);
            } catch (e) {}
          },
          saveDraft() {
            try {
              const fields = {};
              let anyValue = Boolean(this.selectedCategory) || Boolean(this.selectedTheme) || this.step > 1 || this.memberCount !== 4;
              for (const id of this.DRAFT_FIELDS) {
                const el = document.getElementById(id);
                const v = el ? el.value : '';
                fields[id] = v;
                if (v && v.trim() !== '') anyValue = true;
              }
              if (!anyValue && !this.paymentFile && !this.solutionFile) return;
              localStorage.setItem(this.DRAFT_KEY, JSON.stringify({
                step: this.step,
                memberCount: this.memberCount,
                selectedCategory: this.selectedCategory,
                selectedTheme: this.selectedTheme,
                confirmTerms: this.confirmTerms,
                fields
              }));
              this.hasDraft = true;
            } catch (e) {}
          },
          loadDraft() {
            try {
              const raw = localStorage.getItem(this.DRAFT_KEY);
              if (!raw) return;
              const data = JSON.parse(raw);
              if (!data || typeof data !== 'object') return;
              if ([4, 5].includes(data.memberCount)) this.memberCount = Number(data.memberCount);
              if (typeof data.selectedCategory === 'string') this.selectedCategory = data.selectedCategory;
              if (typeof data.selectedTheme === 'string') this.selectedTheme = data.selectedTheme;
              if (typeof data.confirmTerms === 'boolean') this.confirmTerms = data.confirmTerms;
              if (data.step >= 1 && data.step <= 4) this.step = Math.min(3, Number(data.step));
              this.$nextTick(() => {
                if (data.fields && typeof data.fields === 'object') {
                  for (const id of this.DRAFT_FIELDS) {
                    const el = document.getElementById(id);
                    if (el && typeof data.fields[id] === 'string') {
                      el.value = data.fields[id];
                    }
                  }
                }
                this.syncLeader();
                this.hasDraft = true;
              });
            } catch (e) {}
          },
          clearDraft() {
            try { localStorage.removeItem(this.DRAFT_KEY); } catch (e) {}
            this.idbClearFiles();
            this.hasDraft = false;
          },
          resetAllDraft() {
            const form = document.getElementById('registration-form');
            if (form) form.reset();
            this.removePaymentFile();
            this.removeSolutionFile();
            this.selectedCategory = '';
            this.selectedTheme = '';
            this.confirmTerms = false;
            this.privacyConsent = false;
            this.memberCount = 4;
            this.errors = {};
            this.statusMsg = '';
            this.step = 1;
            this.clearDraft();
          },
          openFileDb() {
            return new Promise((resolve, reject) => {
              if (!window.indexedDB) { reject(new Error('No IDB')); return; }
              const req = indexedDB.open('su_hackathon_reg_files_v1', 1);
              req.onupgradeneeded = () => {
                if (!req.result.objectStoreNames.contains('files')) {
                  req.result.createObjectStore('files');
                }
              };
              req.onsuccess = () => resolve(req.result);
              req.onerror = () => reject(req.error);
            });
          },
          async idbPutFile(key, file) {
            try {
              const db = await this.openFileDb();
              const tx = db.transaction('files', 'readwrite');
              tx.objectStore('files').put(file, key);
              this.hasDraft = true;
            } catch (e) {}
          },
          async idbGetFile(key) {
            try {
              const db = await this.openFileDb();
              return await new Promise((resolve) => {
                const tx = db.transaction('files', 'readonly');
                const req = tx.objectStore('files').get(key);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => resolve(null);
              });
            } catch (e) { return null; }
          },
          async idbDeleteFile(key) {
            try {
              const db = await this.openFileDb();
              const tx = db.transaction('files', 'readwrite');
              tx.objectStore('files').delete(key);
            } catch (e) {}
          },
          async idbClearFiles() {
            try {
              const db = await this.openFileDb();
              const tx = db.transaction('files', 'readwrite');
              tx.objectStore('files').clear();
            } catch (e) {}
          },
          async loadStoredFiles() {
            const assignFileToInput = (inputId, file) => {
              const input = document.getElementById(inputId);
              if (!input || !file || typeof DataTransfer === 'undefined') return false;
              const dt = new DataTransfer();
              dt.items.add(file);
              input.files = dt.files;
              return true;
            };
            const payFile = await this.idbGetFile('payment_screenshot');
            if (payFile && payFile instanceof File) {
              if (assignFileToInput('payment_screenshot', payFile)) {
                this.paymentFile = { name: payFile.name, size: this.formatFileSize(payFile.size), type: payFile.type };
                this.previewUrl = URL.createObjectURL(payFile);
                this.hasDraft = true;
              }
            }
            const solFile = await this.idbGetFile('solution_document');
            if (solFile && solFile instanceof File) {
              if (assignFileToInput('solution_document', solFile)) {
                const ext = this.getFileExt(solFile.name);
                this.solutionIsPdf = solFile.type === 'application/pdf' || ext === 'PDF';
                this.solutionFile = { name: solFile.name, size: this.formatFileSize(solFile.size), ext };
                this.solutionPreviewUrl = this.solutionIsPdf ? URL.createObjectURL(solFile) : '';
                this.hasDraft = true;
              }
            }
          },
          statusType: '',
          statusMsg: '',
          errors: {},
          clearError(field) {
            if (this.errors[field]) {
              const next = { ...this.errors };
              delete next[field];
              this.errors = next;
              if (field.endsWith('_phone') && !Object.keys(next).some(key => key.endsWith('_phone'))) this.statusMsg = '';
            }
          },
          showPhoneConflicts(fields) {
            this.errors = fields;
            const member = Object.keys(fields).find(key => /^a[2-5]_phone$/.test(key));
            this.step = member ? 3 : 1;
            this.focusField(member || 'leader_phone');
          },
          focusField(id) {
            // Wait for Alpine to reveal the target step before moving focus.
            this.$nextTick(() => requestAnimationFrame(() => {
              const el = document.getElementById(id);
              if (!el) return;
              el.scrollIntoView({ behavior: 'smooth', block: 'center' });
              if (typeof el.focus === 'function') el.focus({ preventScroll: true });
            }));
          },
          validateStep(targetStep) {
            const errs = {};
            let firstId = '';
            const setErr = (id, msg) => {
              errs[id] = msg;
              if (!firstId) firstId = id;
            };
            const val = (id) => (document.getElementById(id)?.value || '').trim();

            if (targetStep === 1) {
              if (!val('team_name')) setErr('team_name', 'Please enter your team name.');
              if (!val('college')) setErr('college', 'Please enter your college or university.');
              if (!val('leader_name')) setErr('leader_name', 'Please enter the team leader name.');
              const email = val('leader_email');
              if (!email) {
                setErr('leader_email', 'Please enter the leader email.');
              } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                setErr('leader_email', 'Please enter a valid email address.');
              }
              const phone = val('leader_phone').replace(/\D/g, '');
              if (!/^\d{10}$/.test(phone)) {
                setErr('leader_phone', 'Please enter a valid 10-digit mobile number.');
              }
            }

            if (targetStep === 2) {
              if (!this.selectedCategory) setErr('category_group', 'Please select Software or Hardware.');
              if (!this.selectedTheme) setErr('track_group', 'Please select a track.');
              if (!val('ps_no')) setErr('ps_no', 'Please enter the problem statement number.');
              if (!val('ps_name')) setErr('ps_name', 'Please enter the problem statement title.');
            }

            if (targetStep === 3) {
              this.syncLeader();
              if (![4, 5].includes(this.memberCount) || val('member_index') !== String(this.memberCount)) {
                setErr('member_index', 'Select 4 or 5 members.');
              } else {
                const owners = new Map();
                for (let i = 1; i <= this.memberCount; i++) {
                  if (!val('a' + i + '_name')) setErr('a' + i + '_name', 'Please enter Member ' + i + ' name.');
                  const phone = val('a' + i + '_phone');
                  if (!/^\d{10}$/.test(phone)) {
                    setErr('a' + i + '_phone', 'Please enter a valid 10-digit mobile number for Member ' + i + '.');
                  } else if (owners.has(phone)) {
                    setErr('a' + i + '_phone', 'Member ' + owners.get(phone) + ' already uses this number. Enter a different mobile number.');
                  } else {
                    owners.set(phone, i);
                  }
                }
              }
            }

            if (targetStep === 4) {
              const txn = val('transaction_id');
              if (!txn) {
                setErr('transaction_id', 'Please enter your UPI / Transaction ID.');
              } else if (!/^[A-Za-z0-9_-]{12,35}$/.test(txn)) {
                setErr('transaction_id', 'UPI / Transaction ID must be 12 to 35 characters (letters, numbers, - or _).');
              }
              const fileInput = document.getElementById('payment_screenshot');
              if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                setErr('payment_screenshot', 'Please upload your ₹500 payment screenshot.');
              }
              if (!this.confirmTerms) {
                setErr('confirm_terms', 'Please confirm the declaration before submitting.');
              }
              if (!this.privacyConsent) {
                setErr('privacy_consent', 'Please agree to the privacy notice before submitting.');
              }
            }

            this.errors = errs;
            if (firstId) {
              this.focusField(firstId);
              return false;
            }
            return true;
          },
          checkingRoster: false,
          rosterFields() {
            const fields = new URLSearchParams();
            const form = document.getElementById('registration-form');
            for (const key of ['leader_name', 'leader_phone', 'member_index', 'website_url']) {
              fields.set(key, form.elements[key].value);
            }
            for (let i = 2; i <= this.memberCount; i++) {
              for (const suffix of ['name', 'phone']) {
                const key = 'a' + i + '_' + suffix;
                fields.set(key, form.elements[key].value);
              }
            }
            return fields;
          },
          async checkRoster() {
            this.checkingRoster = true;
            const body = this.rosterFields();
            try {
              const response = await fetch('api/register?check_roster=1', { method: 'POST', body });
              const data = await response.json();
              if (body.toString() !== this.rosterFields().toString()) {
                this.statusMsg = 'The roster changed. Please check it again.';
              } else if (response.ok && data.ok) {
                return true;
              } else {
                if (response.status === 409 && data.field_errors) this.showPhoneConflicts(data.field_errors);
                this.statusMsg = data.error || 'Could not verify the roster. Please try again.';
              }
            } catch {
              this.statusMsg = 'Could not verify the roster. Please try again.';
            } finally {
              this.checkingRoster = false;
            }
            this.statusType = 'error';
            return false;
          },
          async nextStep() {
            const current = this.step;
            await this.goToStep(Math.min(4, current + 1));
            if (this.step > current) {
              window.scrollTo({ top: this.$el.getBoundingClientRect().top + window.scrollY - 110, behavior: 'smooth' });
            }
          },
          prevStep() {
            this.goToStep(Math.max(1, this.step - 1));
          },
          async goToStep(n) {
            if (this.checkingRoster) return;
            this.statusMsg = '';
            for (let s = this.step; s < n; s++) {
              if (!this.validateStep(s)) {
                this.step = s;
                return;
              }
              if (s === 3) {
                this.step = 3;
                if (!(await this.checkRoster())) return;
              }
            }
            this.step = n;
          },
          copyUpi(upi) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
              navigator.clipboard.writeText(upi).then(() => {
                this.copiedUpi = true;
                setTimeout(() => { this.copiedUpi = false; }, 1800);
              }).catch(() => {});
            }
          },
          formatFileSize(bytes) {
            if (!bytes) return '';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
          },
          getFileExt(name) {
            if (!name || !name.includes('.')) return 'FILE';
            return name.split('.').pop().toUpperCase();
          },
          handlePreview(e) {
            this.clearError('payment_screenshot');
            const file = e.target.files[0];
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            if (!file) {
              this.previewUrl = '';
              this.paymentFile = null;
              return;
            }
            if (file.size > 5 * 1024 * 1024) {
              e.target.value = '';
              this.previewUrl = '';
              this.paymentFile = null;
              this.errors = { ...this.errors, payment_screenshot: 'File size must be 5 MB or less.' };
              return;
            }
            this.paymentFile = { name: file.name, size: this.formatFileSize(file.size), type: file.type };
            this.previewUrl = URL.createObjectURL(file);
            this.idbPutFile('payment_screenshot', file);
            this.saveDraft();
          },
          removePaymentFile() {
            const input = document.getElementById('payment_screenshot');
            if (input) input.value = '';
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = '';
            this.paymentFile = null;
            this.idbDeleteFile('payment_screenshot');
          },
          handleSolutionFile(e) {
            this.clearError('solution_document');
            const file = e.target.files[0];
            if (this.solutionPreviewUrl) URL.revokeObjectURL(this.solutionPreviewUrl);
            if (!file) {
              this.solutionPreviewUrl = '';
              this.solutionFile = null;
              this.solutionIsPdf = false;
              return;
            }
            if (file.size > 10 * 1024 * 1024) {
              e.target.value = '';
              this.solutionPreviewUrl = '';
              this.solutionFile = null;
              this.solutionIsPdf = false;
              this.errors = { ...this.errors, solution_document: 'File size must be 10 MB or less.' };
              return;
            }
            const ext = this.getFileExt(file.name);
            this.solutionIsPdf = file.type === 'application/pdf' || ext === 'PDF';
            this.solutionFile = { name: file.name, size: this.formatFileSize(file.size), ext };
            this.solutionPreviewUrl = this.solutionIsPdf ? URL.createObjectURL(file) : '';
            this.idbPutFile('solution_document', file);
            this.saveDraft();
          },
          removeSolutionFile() {
            const input = document.getElementById('solution_document');
            if (input) input.value = '';
            if (this.solutionPreviewUrl) URL.revokeObjectURL(this.solutionPreviewUrl);
            this.solutionPreviewUrl = '';
            this.solutionFile = null;
            this.solutionIsPdf = false;
            this.idbDeleteFile('solution_document');
          },
          async submitForm(e) {
            if (this._isSubmittingLock || this.submitting || this.cooldownSeconds > 0) return;
            this._isSubmittingLock = true;
            try {
              for (let s = 1; s <= 4; s++) {
                if (!this.validateStep(s)) {
                  this.step = s;
                  return;
                }
              }
              if (!this.checkClientRateLimit()) return;
              this.submitting = true;
              this.statusType = '';
              this.statusMsg = '';
              const fd = new FormData(e.target);
              const res = await fetch(e.target.action, { method: 'POST', body: fd });
              const data = await res.json();
              if (res.status === 429) {
                const waitSec = Number(data.retry_after || 60);
                this.recordClientAttempt(waitSec);
                this.statusType = 'error';
                this.statusMsg = data.error || ('Too many requests. Please wait ' + waitSec + 's.');
              } else if (data.ok) {
                this.recordClientAttempt(30);
                this.statusType = 'success';
                this.statusMsg = data.message + ' (Registration ID: ' + (data.public_id || ('#' + data.id)) + ')';
                e.target.reset();
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                if (this.solutionPreviewUrl) URL.revokeObjectURL(this.solutionPreviewUrl);
                this.previewUrl = '';
                this.paymentFile = null;
                this.solutionPreviewUrl = '';
                this.solutionFile = null;
                this.solutionIsPdf = false;
                this.selectedCategory = '';
                this.selectedTheme = '';
                this.confirmTerms = false;
                this.privacyConsent = false;
                this.memberCount = 4;
                this.errors = {};
                this.step = 1;
                this.clearDraft();
                this.$nextTick(() => this.clearDraft());
              } else {
                if (res.status === 409 && data.field_errors) this.showPhoneConflicts(data.field_errors);
                this.recordClientAttempt(10);
                this.statusType = 'error';
                this.statusMsg = data.error || 'Submission failed.';
              }
            } catch (err) {
              this.statusType = 'error';
              this.statusMsg = 'Could not reach registration server. Please try again.';
            } finally {
              this.submitting = false;
              this._isSubmittingLock = false;
            }
          }
        }"
      >
        <!-- Step Progress Indicator -->
        <nav class="mb-7 rounded-2xl bg-[#F8FAFC] border border-slate-200 p-1.5 grid grid-cols-2 sm:grid-cols-4 gap-1.5" aria-label="Registration steps">
          <template x-for="(label, idx) in steps" :key="idx">
            <button
              type="button"
              @click="goToStep(idx + 1)"
              :class="step === (idx + 1)
                ? 'bg-white border-slate-200 shadow-sm text-[#0E1A33]'
                : (step > (idx + 1)
                  ? 'bg-transparent border-transparent text-[#0E1A33] hover:bg-white/70'
                  : 'bg-transparent border-transparent text-[#64748B] hover:text-[#0E1A33] hover:bg-white/60')"
              :aria-current="step === idx + 1 ? 'step' : null"
              class="h-full w-full rounded-xl border px-2 lg:px-3.5 py-2.5 text-left flex items-center gap-2 lg:gap-3 transition-all cursor-pointer"
            >
              <span
                class="w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                :class="step === (idx + 1) ? 'bg-[#0B5EB8] text-white' : (step > (idx + 1) ? 'bg-[#0E1A33] text-white' : 'bg-white border border-slate-200 text-[#64748B]')"
              >
                <span x-show="step <= idx + 1" x-text="'0' + (idx + 1)"></span>
                <span x-show="step > idx + 1" x-cloak><?= icon('check-tick-circle', 'w-4 h-4') ?></span>
              </span>
              <span class="text-xs font-bold leading-snug" x-text="label"></span>
            </button>
          </template>
        </nav>

        <form
          id="registration-form"
          action="api/register"
          method="POST"
          enctype="multipart/form-data"
          novalidate
          class="space-y-6"
          @input="saveDraft()"
          @change="saveDraft()"
          @submit.prevent="submitForm($event)"
        >
          <input type="text" name="website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
          <!-- Step 01: Team & Leader Details -->
          <div x-show="step === 1" class="rounded-2xl bg-white border border-slate-200 shadow-[0_12px_36px_-12px_rgba(14,26,51,0.08)] p-4 sm:p-8">
            <div class="flex items-start justify-between gap-4 pb-5 border-b border-slate-100">
              <div>
                <div class="flex items-center gap-2.5">
                  <span class="hidden sm:inline-block whitespace-nowrap px-2.5 py-1 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider">Step 01</span>
                  <h3 class="text-lg sm:text-xl font-extrabold text-[#0E1A33]">Team &amp; Leader Information</h3>
                </div>
                <p class="mt-1.5 text-xs sm:text-sm text-[#52607A]">Enter your team name, college, and the team leader’s contact details.</p>
              </div>
              <span class="font-mono text-xs font-semibold text-[#64748B] tabular-nums shrink-0">1 / 4</span>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
              <div>
                <label for="team_name" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Team Name <span class="text-red-600">*</span>
                </label>
                <input
                  id="team_name" name="team_name" type="text" required maxlength="150"
                  placeholder="e.g. Code Warriors"
                  @input="clearError('team_name')"
                  :class="errors.team_name ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.team_name" x-text="errors.team_name" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="college" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  College / University <span class="text-red-600">*</span>
                </label>
                <input
                  id="college" name="college" type="text" required maxlength="200"
                  placeholder="e.g. Sangam University"
                  @input="clearError('college')"
                  :class="errors.college ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.college" x-text="errors.college" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="leader_name" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Leader Name <span class="text-red-600">*</span>
                </label>
                <input
                  id="leader_name" name="leader_name" type="text" required maxlength="150"
                  placeholder="Leader’s full name" autocomplete="name"
                  @input="clearError('leader_name'); syncLeader()"
                  :class="errors.leader_name ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.leader_name" x-text="errors.leader_name" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="leader_email" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Leader Email <span class="text-red-600">*</span>
                </label>
                <input
                  id="leader_email" name="leader_email" type="email" required maxlength="190"
                  placeholder="leader@example.com" autocomplete="email"
                  @input="clearError('leader_email')"
                  :class="errors.leader_email ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.leader_email" x-text="errors.leader_email" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="leader_phone" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Leader Phone <span class="text-red-600">*</span>
                </label>
                <input
                  id="leader_phone" name="leader_phone" type="tel" required minlength="10" maxlength="10" inputmode="numeric" pattern="[0-9]{10}"
                  placeholder="10-digit number" autocomplete="tel-national"
                  @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10); clearError('leader_phone'); clearError('a1_phone'); syncLeader()"
                  :aria-invalid="!!errors.leader_phone" aria-describedby="leader_phone-error"
                  :class="errors.leader_phone ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p id="leader_phone-error" x-show="errors.leader_phone" x-text="errors.leader_phone" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="mentor_name" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Faculty / Team Mentor
                </label>
                <input
                  id="mentor_name" name="mentor_name" type="text" maxlength="150"
                  placeholder="Mentor’s full name"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 text-base sm:text-sm text-[#0E1A33] focus:outline-none focus:border-[#0B5EB8]"
                >
              </div>
            </div>
          </div>

          <!-- Step 02: Track & Problem Statement -->
          <div x-show="step === 2" x-cloak class="rounded-2xl bg-white border border-slate-200 shadow-[0_12px_36px_-12px_rgba(14,26,51,0.08)] p-4 sm:p-8">
            <div class="flex items-start justify-between gap-4 pb-5 border-b border-slate-100">
              <div>
                <div class="flex items-center gap-2.5">
                  <span class="hidden sm:inline-block whitespace-nowrap px-2.5 py-1 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider">Step 02</span>
                  <h3 class="text-lg sm:text-xl font-extrabold text-[#0E1A33]">Track &amp; Problem Statement</h3>
                </div>
                <p class="mt-1.5 text-xs sm:text-sm text-[#52607A]">Choose a category and track, pick your problem statement, and upload your solution document if you have one ready.</p>
              </div>
              <span class="font-mono text-xs font-semibold text-[#64748B] tabular-nums shrink-0">2 / 4</span>
            </div>
            <p class="mt-5 text-xs font-semibold text-[#0E1A33]">
              Select Category <span class="text-red-600">*</span>
            </p>
            <input type="hidden" name="category" x-model="selectedCategory">

            <div
              id="category_group"
              tabindex="-1"
              class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl p-1"
              :class="errors.category_group ? 'ring-2 ring-red-500/40 bg-red-50/30' : ''"
              role="radiogroup"
              aria-label="Select category"
            >
              <button
                type="button"
                role="radio"
                :aria-checked="(selectedCategory === 'Software').toString()"
                @click="if (selectedCategory !== 'Software') { selectedCategory = 'Software'; selectedTheme = ''; } clearError('category_group')"
                :class="selectedCategory === 'Software' ? 'border-[#0B5EB8] bg-[#0B5EB8]/[0.05]' : 'border-slate-200 bg-white hover:border-slate-300'"
                class="text-left rounded-xl border p-4 transition-colors cursor-pointer flex items-center gap-3.5"
              >
                <span
                  class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                  :class="selectedCategory === 'Software' ? 'bg-[#0B5EB8] text-white' : 'bg-[#0B5EB8]/10 text-[#0B5EB8]'"
                >
                  <?= icon('code', 'w-5 h-5') ?>
                </span>
                <div>
                  <p class="text-sm font-extrabold text-[#0E1A33]">Software</p>
                  <p class="text-xs text-[#64748B]">AI/ML, Web3, FinTech &amp; Open Innovation</p>
                </div>
              </button>

              <button
                type="button"
                role="radio"
                :aria-checked="(selectedCategory === 'Hardware').toString()"
                @click="if (selectedCategory !== 'Hardware') { selectedCategory = 'Hardware'; selectedTheme = ''; } clearError('category_group')"
                :class="selectedCategory === 'Hardware' ? 'border-[#0B5EB8] bg-[#0B5EB8]/[0.05]' : 'border-slate-200 bg-white hover:border-slate-300'"
                class="text-left rounded-xl border p-4 transition-colors cursor-pointer flex items-center gap-3.5"
              >
                <span
                  class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                  :class="selectedCategory === 'Hardware' ? 'bg-[#0B5EB8] text-white' : 'bg-[#0B5EB8]/10 text-[#0B5EB8]'"
                >
                  <?= icon('settings-01', 'w-5 h-5') ?>
                </span>
                <div>
                  <p class="text-sm font-extrabold text-[#0E1A33]">Hardware</p>
                  <p class="text-xs text-[#64748B]">IoT, Smart Campus, Robotics &amp; HealthTech</p>
                </div>
              </button>
            </div>
            <p x-show="errors.category_group" x-text="errors.category_group" class="mt-1.5 text-xs font-medium text-red-600"></p>

            <p class="mt-5 text-xs font-semibold text-[#0E1A33]">
              Select a track <span class="text-red-600">*</span>
            </p>

            <input type="hidden" name="theme" x-model="selectedTheme">

            <div
              x-show="!selectedCategory"
              class="mt-3 rounded-xl border border-dashed border-slate-300 bg-[#F8FAFC] p-4 text-xs text-[#64748B]"
            >
              Select <strong>Software</strong> or <strong>Hardware</strong> above to view the available tracks.
            </div>

            <div
              id="track_group"
              x-show="selectedCategory !== ''"
              x-cloak
              tabindex="-1"
              class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 rounded-xl p-1"
              :class="errors.track_group ? 'ring-2 ring-red-500/40 bg-red-50/30' : ''"
              role="radiogroup"
              aria-label="Select track"
            >
              <?php foreach ($tracks as $t): ?>
                <button
                  type="button"
                  role="radio"
                  x-show="selectedCategory === '<?= htmlspecialchars($t['category'] ?? 'Software', ENT_QUOTES) ?>'"
                  :aria-checked="(selectedTheme === <?= htmlspecialchars(json_encode($t['name']), ENT_QUOTES) ?>).toString()"
                  @click="selectedTheme = <?= htmlspecialchars(json_encode($t['name']), ENT_QUOTES) ?>; clearError('track_group')"
                  :class="selectedTheme === <?= htmlspecialchars(json_encode($t['name']), ENT_QUOTES) ?> ? 'border-[#0B5EB8] bg-[#0B5EB8]/[0.04]' : 'border-slate-200 bg-white hover:border-slate-300'"
                  class="text-left rounded-xl border p-3.5 transition-colors cursor-pointer flex items-center gap-3 min-h-[60px]"
                >
                  <span
                    class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                    :class="selectedTheme === <?= htmlspecialchars(json_encode($t['name']), ENT_QUOTES) ?> ? 'bg-[#0B5EB8] text-white' : 'bg-[#0B5EB8]/10 text-[#0B5EB8]'"
                  >
                    <?= icon($t['icon'], 'w-4 h-4') ?>
                  </span>
                  <div class="min-w-0">
                    <p class="text-sm font-bold text-[#0E1A33] leading-snug truncate"><?= htmlspecialchars(typeset($t['name'])) ?></p>
                    <p class="text-xs text-[#64748B] tabular-nums"><?= sprintf('%02d', (int)count($t['problems'])) ?> Problem Statements</p>
                  </div>
                </button>
              <?php endforeach; ?>
            </div>
            <p x-show="errors.track_group" x-text="errors.track_group" class="mt-1.5 text-xs font-medium text-red-600"></p>

            <!-- Problem Statements from DB for Selected Track -->
            <?php foreach ($tracks as $t): ?>
              <?php
                $tPs = !empty($t['problem_items'])
                  ? $t['problem_items']
                  : array_map(
                      static fn(int $i, string $title): array => ['ps_no' => sprintf('PS-%02d', $i + 1), 'title' => $title],
                      array_keys($t['problems'] ?? []),
                      $t['problems'] ?? []
                    );
              ?>
              <?php if (!empty($tPs)): ?>
                <div
                  x-show="selectedTheme === <?= htmlspecialchars(json_encode($t['name']), ENT_QUOTES) ?>"
                  x-cloak
                  class="mt-5 rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4"
                >
                  <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0B5EB8] mb-3">
                    Select a Problem Statement from <?= htmlspecialchars($t['name']) ?>
                  </p>
                  <div class="grid grid-cols-1 gap-2.5">
                    <?php foreach ($tPs as $psItem): ?>
                      <button
                        type="button"
                        @click="
                          document.getElementById('ps_no').value = <?= htmlspecialchars(json_encode($psItem['ps_no']), ENT_QUOTES) ?>;
                          document.getElementById('ps_name').value = <?= htmlspecialchars(json_encode($psItem['title']), ENT_QUOTES) ?>;
                          clearError('ps_no');
                          clearError('ps_name');
                          saveDraft();
                        "
                        class="text-left rounded-xl bg-white border border-slate-200 hover:border-[#0B5EB8] px-3.5 py-2.5 flex items-start gap-3 transition-colors cursor-pointer"
                      >
                        <span class="px-2 py-0.5 rounded-md bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold shrink-0 mt-0.5">
                          <?= htmlspecialchars($psItem['ps_no']) ?>
                        </span>
                        <span class="text-xs sm:text-sm font-semibold text-[#0E1A33] leading-snug">
                          <?= htmlspecialchars(typeset($psItem['title'])) ?>
                        </span>
                      </button>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
              <div>
                <label for="ps_no" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Problem Statement No. <span class="text-red-600">*</span>
                </label>
                <input
                  id="ps_no" name="ps_no" type="text" required maxlength="50"
                  placeholder="e.g. AI-01"
                  @input="clearError('ps_no')"
                  :class="errors.ps_no ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.ps_no" x-text="errors.ps_no" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="ps_name" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Problem Statement Title <span class="text-red-600">*</span>
                </label>
                <input
                  id="ps_name" name="ps_name" type="text" required maxlength="255"
                  placeholder="Title from the problem list"
                  @input="clearError('ps_name')"
                  :class="errors.ps_name ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.ps_name" x-text="errors.ps_name" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="github" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  GitHub URL
                </label>
                <input
                  id="github" name="github" type="url" maxlength="255"
                  placeholder="https://github.com/username"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 text-base sm:text-sm text-[#0E1A33] focus:outline-none focus:border-[#0B5EB8]"
                >
              </div>

              <div>
                <label for="linkedin" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  LinkedIn URL
                </label>
                <input
                  id="linkedin" name="linkedin" type="url" maxlength="255"
                  placeholder="https://linkedin.com/in/name"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 text-base sm:text-sm text-[#0E1A33] focus:outline-none focus:border-[#0B5EB8]"
                >
              </div>

              <div class="sm:col-span-2">
                <label for="solution_document" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Solution Document / PPT / PDF (Max 10&nbsp;MB)
                </label>

                <div
                  x-show="!solutionFile"
                  @dragover.prevent="dragSolution = true"
                  @dragleave.prevent="dragSolution = false"
                  @drop.prevent="dragSolution = false"
                  :class="errors.solution_document ? 'border-red-500 bg-red-50/40' : (dragSolution ? 'border-[#0B5EB8] bg-[#0B5EB8]/[0.04]' : 'border-slate-300 bg-[#F8FAFC] hover:border-[#0B5EB8] hover:bg-[#0B5EB8]/[0.02]')"
                  class="relative rounded-2xl border-2 border-dashed p-6 text-center transition-colors focus-within:ring-2 focus-within:ring-[#0B5EB8]/20"
                >
                  <input
                    id="solution_document" name="solution_document" type="file"
                    accept=".pdf,.doc,.docx,.ppt,.pptx"
                    @change="handleSolutionFile($event)"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                  >
                  <div class="w-11 h-11 mx-auto rounded-xl bg-[#0B5EB8]/10 text-[#0B5EB8] flex items-center justify-center">
                    <?= icon('upload-up', 'w-5 h-5') ?>
                  </div>
                  <p class="mt-3 text-sm font-bold text-[#0E1A33]">
                    Click to upload or drag &amp; drop your solution file
                  </p>
                  <p class="mt-1 text-xs text-[#64748B]">
                    Supports PDF, DOC, DOCX, PPT, PPTX · Max 10&nbsp;MB
                  </p>
                </div>

                <!-- Solution File Preview Card -->
                <div x-show="solutionFile" x-cloak class="rounded-2xl border border-slate-200 bg-[#F8FAFC] overflow-hidden">
                  <div class="px-4 py-3.5 bg-white flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                      <span
                        class="px-2.5 py-1.5 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider shrink-0"
                        x-text="solutionFile?.ext || 'FILE'"
                      ></span>
                      <div class="min-w-0">
                        <p class="text-sm font-bold text-[#0E1A33] truncate" x-text="solutionFile?.name"></p>
                        <p class="text-xs text-[#64748B] tabular-nums" x-text="(solutionFile?.size || '') + ' · Ready to upload'"></p>
                      </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                      <template x-if="solutionIsPdf && solutionPreviewUrl">
                        <a
                          :href="solutionPreviewUrl"
                          target="_blank"
                          rel="noopener"
                          class="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-[#0E1A33] transition-colors"
                        >
                          Open
                        </a>
                      </template>
                      <button
                        type="button"
                        @click="document.getElementById('solution_document').click()"
                        class="min-h-[44px] px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-[#0B5EB8] transition-colors cursor-pointer"
                      >
                        Replace
                      </button>
                      <button
                        type="button"
                        @click="removeSolutionFile()"
                        class="min-h-[44px] px-4 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-xs font-semibold text-red-600 transition-colors cursor-pointer"
                      >
                        Remove
                      </button>
                    </div>
                  </div>
                  <template x-if="solutionIsPdf && solutionPreviewUrl">
                    <div class="border-t border-slate-200 bg-slate-100 p-3">
                      <iframe :src="solutionPreviewUrl" title="Solution PDF Preview" class="w-full h-64 rounded-xl border border-slate-200 bg-white"></iframe>
                    </div>
                  </template>
                </div>

                <p x-show="errors.solution_document" x-text="errors.solution_document" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>
            </div>
          </div>

          <!-- Step 03: Team Members (4–5) -->
          <div x-show="step === 3" x-cloak class="rounded-2xl bg-white border border-slate-200 shadow-[0_12px_36px_-12px_rgba(14,26,51,0.08)] p-4 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
              <div>
                <div class="flex items-center gap-2.5">
                  <span class="hidden sm:inline-block whitespace-nowrap px-2.5 py-1 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider">Step 03</span>
                  <h3 class="text-lg sm:text-xl font-extrabold text-[#0E1A33]">Team roster (4–5&nbsp;members)</h3>
                </div>
                <p class="mt-1.5 text-xs sm:text-sm text-[#52607A]">The team leader is Member 1. Each member needs a different 10-digit mobile number and can join only one team.</p>
              </div>
              <div class="flex items-center gap-2.5 shrink-0">
                <label for="member_index" class="text-xs font-semibold text-[#52607A]">Total Members (Min 4, Max 5):</label>
                <select id="member_index" name="member_index" required @change="clearError('member_index')" x-model.number="memberCount" class="shrink-0 min-h-[44px] px-3 py-1.5 rounded-xl border border-slate-200 text-sm font-bold text-[#0E1A33] bg-white focus:outline-none focus:border-[#0B5EB8]">
                  <?php for ($i = 4; $i <= 5; $i++): ?>
                    <option value="<?= $i ?>"><?= $i ?> Members</option>
                  <?php endfor; ?>
                </select>
              </div>
            </div>

            <p x-show="errors.member_index" x-text="errors.member_index" role="alert" class="mt-2 text-sm text-red-600"></p>
            <div class="mt-6 space-y-4">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <div x-show="memberCount >= <?= $i ?>" x-cloak class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4 sm:p-5">
                  <div class="flex items-center justify-between mb-3.5">
                    <span class="font-mono text-xs font-bold uppercase tracking-wider text-[#0B5EB8]">Member 0<?= $i ?><?= $i === 1 ? ' (Team leader)' : '' ?></span>
                    <?php if ($i === 1): ?>
                      <button type="button" @click="goToStep(1); focusField(errors.leader_phone ? 'leader_phone' : 'leader_name')" class="min-h-[44px] px-2 text-xs font-bold text-[#0B5EB8]">Edit leader</button>
                    <?php endif; ?>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                      <label for="a<?= $i ?>_name" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                        Member <?= $i ?> Name <span class="text-red-600">*</span>
                      </label>
                      <input
                        <?= $i === 1 ? 'readonly' : '' ?>
                        :disabled="memberCount < <?= $i ?>" :required="memberCount >= <?= $i ?>"
                        id="a<?= $i ?>_name" name="a<?= $i ?>_name" type="text" maxlength="150"
                        placeholder="<?= $i === 1 ? 'Filled in from step 1' : 'Full name' ?>"
                        @input="clearError('a<?= $i ?>_name')"
                        :class="errors['a<?= $i ?>_name'] ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border bg-white text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                      >
                      <p x-show="errors['a<?= $i ?>_name']" x-text="errors['a<?= $i ?>_name']" class="mt-1.5 text-xs font-medium text-red-600"></p>
                    </div>
                    <div>
                      <label for="a<?= $i ?>_phone" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                        Member <?= $i ?> Phone <span class="text-red-600">*</span>
                      </label>
                      <input
                        <?= $i === 1 ? 'readonly' : '' ?>
                        :disabled="memberCount < <?= $i ?>" :required="memberCount >= <?= $i ?>"
                        id="a<?= $i ?>_phone" name="a<?= $i ?>_phone" type="tel" minlength="10" maxlength="10" inputmode="numeric" pattern="[0-9]{10}"
                        placeholder="<?= $i === 1 ? 'Filled in from step 1' : '10-digit number' ?>"
                        @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10); clearError('a<?= $i ?>_phone')"
                        :aria-invalid="!!errors['a<?= $i ?>_phone']" aria-describedby="a<?= $i ?>_phone-error"
                        :class="errors['a<?= $i ?>_phone'] ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border bg-white text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                      >
                      <p id="a<?= $i ?>_phone-error" x-show="errors['a<?= $i ?>_phone']" x-text="errors['a<?= $i ?>_phone']" class="mt-1.5 text-xs font-medium text-red-600"></p>
                    </div>
                  </div>
                </div>
              <?php endfor; ?>
            </div>
          </div>

          <!-- Step 04: Initial Registration Payment -->
          <div x-show="step === 4" x-cloak class="rounded-2xl bg-white border border-slate-200 shadow-[0_12px_36px_-12px_rgba(14,26,51,0.08)] p-4 sm:p-8">
            <div class="flex items-start justify-between gap-4 pb-5 border-b border-slate-100">
              <div>
                <div class="flex items-center gap-2.5">
                  <span class="hidden sm:inline-block whitespace-nowrap px-2.5 py-1 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider">Step 04</span>
                  <h3 class="text-lg sm:text-xl font-extrabold text-[#0E1A33]">Initial Fee &amp; Payment Verification</h3>
                </div>
                <p class="mt-1.5 text-xs sm:text-sm text-[#52607A]">Pay the ₹500 initial fee using the QR code or UPI ID below, then upload your payment screenshot.</p>
              </div>
              <span class="font-mono text-xs font-semibold text-[#64748B] tabular-nums shrink-0">4 / 4</span>
            </div>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4">
              <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#64748B]">Pay Now</p>
                <p class="mt-0.5 text-base font-extrabold text-[#0E1A33] tabular-nums">₹500 <span class="text-xs font-medium text-[#64748B]">(Non-refundable)</span></p>
              </div>
              <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#64748B]">After Idea Selection</p>
                <p class="mt-0.5 text-base font-extrabold text-[#0E1A33] tabular-nums">₹1,500</p>
              </div>
              <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#64748B]">Total Team Fee</p>
                <p class="mt-0.5 text-base font-extrabold text-[#0B5EB8] tabular-nums">₹2,000</p>
              </div>
            </div>

            <?php
              $upi_id = '9928271130-1@ax';
              $qr_src = 'assets/img/payment-qr.jpeg';
            ?>
            <!-- Payment QR Card -->
            <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 flex flex-col sm:flex-row items-center gap-5">
              <div class="w-40 h-40 rounded-xl border border-slate-200 bg-white p-2 flex items-center justify-center shrink-0">
                <img
                  src="<?= htmlspecialchars($qr_src, ENT_QUOTES) ?>"
                  alt="UPI Payment QR Code for ₹500 Initial Fee" width="575" height="583" loading="lazy"
                  class="w-full h-full object-contain rounded-lg"
                >
              </div>
              <div class="flex-1 text-center sm:text-left">
                <span class="inline-block px-2.5 py-1 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] font-mono text-xs font-bold uppercase tracking-wider">
                  Scan &amp; Pay · UPI
                </span>
                <h4 class="mt-2 text-base font-extrabold text-[#0E1A33]">Pay ₹500 Initial Registration Fee</h4>
                <p class="mt-1 text-xs sm:text-sm text-[#52607A] leading-relaxed">
                  Scan with Google Pay, PhonePe, Paytm, or any UPI app. After paying, enter your 12–35&nbsp;character UPI / Transaction ID and upload the payment screenshot below.
                </p>
                <div class="mt-3 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2">
                  <span class="text-xs font-semibold text-[#64748B]">UPI ID:</span>
                  <code class="text-xs font-bold text-[#0E1A33] select-all"><?= htmlspecialchars($upi_id) ?></code>
                  <button
                    type="button"
                    @click="copyUpi('<?= htmlspecialchars($upi_id, ENT_QUOTES) ?>')"
                    class="ml-1 min-h-[44px] px-4 rounded-lg bg-white border border-slate-200 hover:border-[#0B5EB8] text-xs font-bold text-[#0B5EB8] transition-colors cursor-pointer"
                    x-text="copiedUpi ? 'Copied!' : 'Copy'"
                  >Copy</button>
                </div>
              </div>
            </div>

            <input type="hidden" name="initial_amount_paid" value="500">

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
              <div>
                <label for="transaction_id" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  UPI / Transaction ID <span class="text-red-600">*</span>
                </label>
                <input
                  id="transaction_id" name="transaction_id" type="text" required minlength="12" maxlength="35" pattern="[A-Za-z0-9_-]{12,35}"
                  placeholder="e.g. 412345678901"
                  @input="$el.value = $el.value.replace(/[^A-Za-z0-9_-]/g, '').slice(0, 35); clearError('transaction_id')"
                  :class="errors.transaction_id ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200 focus:border-[#0B5EB8]'"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-base sm:text-sm text-[#0E1A33] focus:outline-none"
                >
                <p x-show="errors.transaction_id" x-text="errors.transaction_id" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <div>
                <label for="payment_id" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Payment Reference / ID
                </label>
                <input
                  id="payment_id" name="payment_id" type="text" maxlength="120"
                  placeholder="ID from your payment receipt"
                  class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 text-base sm:text-sm text-[#0E1A33] focus:outline-none focus:border-[#0B5EB8]"
                >
              </div>

              <div class="sm:col-span-2">
                <label for="payment_screenshot" class="block text-xs font-semibold text-[#0E1A33] mb-1.5">
                  Payment Screenshot (JPG / PNG / WEBP, Max 5&nbsp;MB) <span class="text-red-600">*</span>
                </label>

                <div
                  x-show="!previewUrl"
                  @dragover.prevent="dragPayment = true"
                  @dragleave.prevent="dragPayment = false"
                  @drop.prevent="dragPayment = false"
                  :class="errors.payment_screenshot ? 'border-red-500 bg-red-50/40 ring-2 ring-red-500/20' : (dragPayment ? 'border-[#0B5EB8] bg-[#0B5EB8]/[0.04]' : 'border-slate-300 bg-[#F8FAFC] hover:border-[#0B5EB8] hover:bg-[#0B5EB8]/[0.02]')"
                  class="relative rounded-2xl border-2 border-dashed p-6 text-center transition-colors focus-within:ring-2 focus-within:ring-[#0B5EB8]/20"
                >
                  <input
                    id="payment_screenshot" name="payment_screenshot" type="file" required
                    accept="image/jpeg,image/png,image/webp"
                    @change="handlePreview($event)"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                  >
                  <div class="w-11 h-11 mx-auto rounded-xl bg-[#0B5EB8]/10 text-[#0B5EB8] flex items-center justify-center">
                    <?= icon('photo-image-plus', 'w-5 h-5') ?>
                  </div>
                  <p class="mt-3 text-sm font-bold text-[#0E1A33]">
                    Click to upload or drag &amp; drop payment screenshot
                  </p>
                  <p class="mt-1 text-xs text-[#64748B]">
                    JPG, PNG or WEBP · Max 5&nbsp;MB
                  </p>
                </div>

                <!-- Payment Screenshot Preview Card -->
                <div x-show="previewUrl" x-cloak class="rounded-2xl border border-slate-200 bg-[#F8FAFC] overflow-hidden">
                  <div class="p-4 flex items-center justify-center bg-slate-100/70">
                    <img
                      :src="previewUrl"
                      alt="Payment screenshot preview"
                      class="max-h-64 w-auto rounded-xl border border-slate-200 bg-white object-contain shadow-sm"
                    >
                  </div>
                  <div class="px-4 py-3 bg-white border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                      <p class="text-sm font-bold text-[#0E1A33] truncate" x-text="paymentFile?.name || 'Payment Screenshot'"></p>
                      <p class="text-xs text-[#64748B] tabular-nums" x-text="(paymentFile?.size || '') + ' · Ready to upload'"></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                      <button
                        type="button"
                        @click="document.getElementById('payment_screenshot').click()"
                        class="min-h-[44px] px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-[#0B5EB8] transition-colors cursor-pointer"
                      >
                        Replace
                      </button>
                      <button
                        type="button"
                        @click="removePaymentFile()"
                        class="min-h-[44px] px-4 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-xs font-semibold text-red-600 transition-colors cursor-pointer"
                      >
                        Remove
                      </button>
                    </div>
                  </div>
                </div>

                <p x-show="errors.payment_screenshot" x-text="errors.payment_screenshot" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <!-- Final Confirmation Checkbox -->
              <div class="sm:col-span-2">
                <label
                  for="confirm_terms"
                  :class="errors.confirm_terms ? 'border-red-500 bg-red-50/40 ring-2 ring-red-500/20' : 'border-slate-200 bg-[#F8FAFC] hover:border-slate-300'"
                  class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition-colors"
                >
                  <input
                    id="confirm_terms"
                    name="confirm_terms"
                    type="checkbox"
                    value="1"
                    required
                    x-model="confirmTerms"
                    @change="clearError('confirm_terms')"
                    class="mt-0.5 w-5 h-5 rounded border-slate-300 text-[#0B5EB8] focus:ring-[#0B5EB8] shrink-0 cursor-pointer"
                  >
                  <span class="text-xs sm:text-sm text-[#0E1A33] leading-relaxed">
                    I confirm that all team details and payment information are accurate, the ₹500 initial fee is non-refundable, and our team agrees to the <a href="rules" target="_blank" class="text-[#0B5EB8] font-semibold hover:underline">SU_Hackathon 2.0 rules</a>. <span class="text-red-600 font-bold">*</span>
                  </span>
                </label>
                <p x-show="errors.confirm_terms" x-text="errors.confirm_terms" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>

              <?php if (message_channel_enabled('whatsapp')): ?>
                <!-- Optional, separate opt-in: it can be refused freely -->
                <label for="whatsapp_opt_in" class="sm:col-span-2 flex items-start gap-3 rounded-xl border border-slate-200 bg-[#F8FAFC] hover:border-slate-300 p-4 cursor-pointer transition-colors">
                  <input id="whatsapp_opt_in" name="whatsapp_opt_in" type="checkbox" value="1" class="mt-0.5 w-5 h-5 rounded border-slate-300 shrink-0 cursor-pointer">
                  <span class="text-xs sm:text-sm text-[#0E1A33] leading-relaxed">
                    Also send registration updates to the team leader’s mobile number on WhatsApp (optional).
                  </span>
                </label>
              <?php endif; ?>

              <!-- DPDP Act consent, asked separately from the declaration and never restored from a draft -->
              <div class="sm:col-span-2">
                <label
                  for="privacy_consent"
                  :class="errors.privacy_consent ? 'border-red-500 bg-red-50/40 ring-2 ring-red-500/20' : 'border-slate-200 bg-[#F8FAFC] hover:border-slate-300'"
                  class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition-colors"
                >
                  <input
                    id="privacy_consent"
                    name="privacy_consent"
                    type="checkbox"
                    value="1"
                    required
                    x-model="privacyConsent"
                    @change="clearError('privacy_consent')"
                    class="mt-0.5 w-5 h-5 rounded border-slate-300 text-[#0B5EB8] focus:ring-[#0B5EB8] shrink-0 cursor-pointer"
                  >
                  <span class="text-xs sm:text-sm text-[#0E1A33] leading-relaxed">
                    I agree to <?= htmlspecialchars($site['university']) ?> using the personal data in this form to run SU_Hackathon 2.0, as described in the <a href="privacy" target="_blank" class="text-[#0B5EB8] font-semibold hover:underline">privacy notice</a>. My team members have read the notice and agree too, and a parent or guardian has agreed for anyone under 18. <span class="text-red-600 font-bold">*</span>
                  </span>
                </label>
                <input type="hidden" name="privacy_notice_version" value="<?= htmlspecialchars(PRIVACY_NOTICE_VERSION) ?>">
                <p class="mt-1.5 text-xs text-[#52607A]">You can <a href="privacy#your-choices" target="_blank" class="text-[#0B5EB8] font-semibold underline">withdraw consent</a> at any time.</p>
                <p x-show="errors.privacy_consent" x-text="errors.privacy_consent" class="mt-1.5 text-xs font-medium text-red-600"></p>
              </div>
            </div>
          </div>

          <!-- Status Alert -->
          <div
            x-show="statusMsg !== ''"
            x-cloak
            aria-live="polite"
            class="p-4 rounded-xl text-sm font-semibold border"
            :class="statusType === 'success' ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : 'bg-red-50 text-red-900 border-red-200'"
            x-text="statusMsg"
          ></div>

          <!-- Wizard Navigation -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
            <p class="text-xs sm:text-sm text-[#52607A] tabular-nums">
              Initial fee: <strong class="text-[#0E1A33]">₹500</strong> (non-refundable) · Total: <strong class="text-[#0E1A33]">₹2,000</strong>
            </p>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-3">
              <button
                type="button"
                x-show="step > 1"
                x-cloak
                @click="prevStep()"
                class="group inline-flex items-center justify-center gap-2 min-h-[46px] px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-[#0E1A33] text-sm font-semibold border border-slate-200 transition-colors cursor-pointer"
              >
                <?= icon('arrow-left', 'w-4 h-4 transition-transform duration-200 group-hover:-translate-x-1') ?>
                <span>Previous</span>
              </button>

              <button
                type="button"
                x-show="step < 4"
                @click="nextStep()" :disabled="checkingRoster"
                class="group inline-flex items-center justify-center gap-2 min-h-[46px] px-6 py-3 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-bold shadow-sm transition-colors cursor-pointer"
              >
                <span x-text="checkingRoster ? 'Checking roster…' : 'Next Step'">Next Step</span>
                <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 group-hover:translate-x-1') ?>
              </button>

              <button
                type="submit"
                x-show="step === 4"
                x-cloak
                :disabled="submitting || cooldownSeconds > 0"
                class="group inline-flex items-center justify-center gap-2 min-h-[46px] px-7 py-3 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-bold shadow-sm hover:-translate-y-0.5 active:scale-[0.98] disabled:opacity-60 transition-[background-color,transform] duration-200 cursor-pointer"
              >
                <span x-text="submitting ? 'Submitting…' : (cooldownSeconds > 0 ? 'Please wait ' + cooldownSeconds + 's' : 'Submit Registration')">Submit Registration</span>
                <span x-show="!submitting && cooldownSeconds === 0"><?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 group-hover:translate-x-1') ?></span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
