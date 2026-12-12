<template>
  <div class="sc" :class="{ 'is-overlay': isOverlay }">
    <!-- HOME -->
    <div v-if="view === 'list'" class="sc-home">
      <div class="sc-intro">
        <h3>Need help?</h3>
        <p>Ticket raise karo — team yahi pe reply karegi.</p>
      </div>

      <button type="button" class="sc-cta" @click="openCreate">
        <i class="fas fa-comment-dots"></i>
        <span>Raise Ticket</span>
      </button>

      <div class="sc-list-head">Recent chats</div>

      <div v-if="loadingList" class="sc-state">
        <i class="fas fa-spinner fa-spin"></i>
      </div>

      <div v-else-if="!tickets.length" class="sc-state">
        <p>Abhi koi ticket nahi hai.</p>
      </div>

      <div v-else class="sc-list">
        <button
          v-for="t in tickets"
          :key="t.id"
          type="button"
          class="sc-item"
          @click="openThread(t.id)"
        >
          <div class="sc-item-left">
            <div class="sc-dot" :class="t.status"></div>
            <div class="sc-item-text">
              <div class="sc-item-title">{{ t.subject }}</div>
              <div class="sc-item-sub">{{ previewText(t.latest_message?.body) || 'Tap to open chat' }}</div>
            </div>
          </div>
          <div class="sc-item-right">
            <span class="sc-time">{{ shortTime(t.last_message_at || t.created_at) }}</span>
            <span class="sc-pill" :class="t.status">{{ statusLabel(t.status) }}</span>
          </div>
        </button>
      </div>

      <div v-if="hasContacts" class="sc-contact">
        <div class="sc-contact-label">Quick contact</div>
        <div class="sc-contact-row">
          <a
            v-if="phones[0]"
            class="sc-contact-chip is-call"
            :href="'tel:' + cleanPhone(phones[0])"
          >
            <i class="fas fa-phone"></i>
            <span>Call</span>
          </a>
          <a
            v-if="whatsapp[0]"
            class="sc-contact-chip is-wa"
            :href="waLink(whatsapp[0])"
            target="_blank"
            rel="noopener noreferrer"
          >
            <i class="fab fa-whatsapp"></i>
            <span>WhatsApp</span>
          </a>
          <a
            v-if="emails[0]"
            class="sc-contact-chip is-mail"
            :href="'mailto:' + emails[0]"
          >
            <i class="fas fa-envelope"></i>
            <span>Email</span>
          </a>
        </div>
      </div>
    </div>

    <!-- CREATE / CHAT: fixed overlay so keyboard + bottom nav work -->
    <Teleport to="body">
      <div
        v-if="isOverlay"
        class="sc-overlay"
        :style="overlayStyle"
      >
        <!-- CREATE -->
        <div v-if="view === 'create'" class="sc-screen sc-create">
          <div class="sc-top">
            <button type="button" class="sc-back" @click="backToList">
              <i class="fas fa-arrow-left"></i>
            </button>
            <div class="sc-top-meta">
              <div class="sc-top-title">New ticket</div>
              <div class="sc-top-sub">Support team yahi pe reply karegi</div>
            </div>
          </div>
          <form class="sc-form" @submit.prevent="createTicket">
            <div class="sc-form-body">
              <div class="sc-hint">
                <i class="fas fa-headset"></i>
                <div>
                  <strong>Chat shuru karo</strong>
                  <span>Subject + pehla message likho — team jaldi reply karegi.</span>
                </div>
              </div>

              <div class="sc-field">
                <label for="sc-subject">Subject</label>
                <input
                  id="sc-subject"
                  ref="createSubjectEl"
                  v-model.trim="createSubject"
                  maxlength="200"
                  placeholder="e.g. Deposit not credited"
                  required
                  enterkeyhint="next"
                  @focus="onInputFocus"
                />
              </div>

              <div class="sc-field sc-field-grow">
                <label for="sc-message">
                  First message
                  <em>{{ createMessage.length }}/5000</em>
                </label>
                <textarea
                  id="sc-message"
                  v-model.trim="createMessage"
                  rows="5"
                  maxlength="5000"
                  placeholder="Issue briefly explain karo..."
                  required
                  enterkeyhint="send"
                  @focus="onInputFocus"
                ></textarea>
              </div>
            </div>

            <div class="sc-form-foot">
              <button
                type="submit"
                class="sc-cta solid"
                :disabled="creating || !createSubject || !createMessage"
              >
                <i class="fas fa-paper-plane"></i>
                <span>{{ creating ? 'Starting...' : 'Start chat' }}</span>
              </button>
            </div>
          </form>
        </div>

        <!-- CHAT -->
        <div v-else-if="view === 'thread'" class="sc-screen sc-chat">
          <div class="sc-top">
            <button type="button" class="sc-back" @click="backToList">
              <i class="fas fa-arrow-left"></i>
            </button>
            <div class="sc-top-meta">
              <div class="sc-top-title">{{ activeTicket?.subject || 'Support' }}</div>
              <div class="sc-top-sub">#{{ activeTicket?.id }} · {{ statusLabel(activeTicket?.status) }}</div>
            </div>
            <button
              v-if="activeTicket && activeTicket.status !== 'closed'"
              type="button"
              class="sc-close"
              @click="closeTicket"
            >Close</button>
          </div>

          <div v-if="loadingThread" class="sc-state grow"><i class="fas fa-spinner fa-spin"></i></div>
          <div v-else ref="chatBox" class="sc-msgs" @touchstart.passive="onMsgsTouch">
            <div
              v-for="m in messages"
              :key="m.id"
              class="sc-msg"
              :class="m.sender_role === 'user' ? 'me' : 'them'"
            >
              <div class="sc-bubble">{{ m.body }}</div>
              <div class="sc-meta">{{ formatTime(m.created_at) }}</div>
            </div>
          </div>

          <form
            v-if="activeTicket?.status !== 'closed'"
            class="sc-bar"
            @submit.prevent="sendReply"
          >
            <input
              ref="replyInput"
              v-model.trim="replyText"
              type="text"
              maxlength="5000"
              placeholder="Message"
              enterkeyhint="send"
              autocomplete="off"
              :disabled="sending"
              @focus="onComposerFocus"
              @blur="onComposerBlur"
            />
            <button type="submit" :disabled="sending || !replyText" aria-label="Send">
              <i class="fas fa-paper-plane"></i>
            </button>
          </form>
          <div v-else class="sc-bar closed">Chat closed</div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script>
import axios from '@axios';
import Swal from 'sweetalert2';

const POLL_MS = 9000;

export default {
  name: 'SupportTicketsPanel',
  props: {
    emails: { type: Array, default: () => [] },
    phones: { type: Array, default: () => [] },
    whatsapp: { type: Array, default: () => [] },
  },
  data() {
    return {
      view: 'list',
      tickets: [],
      loadingList: false,
      createSubject: '',
      createMessage: '',
      creating: false,
      activeTicket: null,
      messages: [],
      loadingThread: false,
      replyText: '',
      sending: false,
      pollTimer: null,
      vvTop: 0,
      vvHeight: 0,
      keyboardOpen: false,
    };
  },
  computed: {
    hasContacts() {
      return this.emails.length || this.phones.length || this.whatsapp.length;
    },
    isOverlay() {
      return this.view === 'create' || this.view === 'thread';
    },
    overlayStyle() {
      const h = this.vvHeight || (typeof window !== 'undefined' ? window.innerHeight : 0);
      const t = this.vvTop || 0;
      return {
        top: `${t}px`,
        height: `${h}px`,
      };
    },
  },
  watch: {
    isOverlay(on) {
      this.syncBodyLock(on);
      if (on) {
        this.bindViewport();
        this.syncViewport();
      } else {
        this.unbindViewport();
      }
    },
  },
  mounted() {
    this.loadTickets();
    this.vvHeight = typeof window !== 'undefined' ? window.innerHeight : 0;
  },
  beforeUnmount() {
    this.stopPoll();
    this.unbindViewport();
    this.syncBodyLock(false);
  },
  methods: {
    cleanPhone(p) {
      return String(p || '').replace(/\s+/g, '');
    },
    waLink(p) {
      return `https://wa.me/${String(p || '').replace(/\D/g, '')}`;
    },
    statusLabel(st) {
      if (st === 'open') return 'Open';
      if (st === 'pending') return 'Replied';
      if (st === 'closed') return 'Closed';
      return st || '';
    },
    previewText(t) {
      const s = String(t || '').trim();
      return s ? s.slice(0, 42) : '';
    },
    formatTime(iso) {
      if (!iso) return '';
      try {
        return new Date(iso).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
      } catch {
        return '';
      }
    },
    shortTime(iso) {
      if (!iso) return '';
      try {
        const d = new Date(iso);
        const same = d.toDateString() === new Date().toDateString();
        return same
          ? d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })
          : d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
      } catch {
        return '';
      }
    },
    syncBodyLock(on) {
      if (typeof document === 'undefined') return;
      document.body.classList.toggle('sc-chat-open', !!on);
      document.documentElement.classList.toggle('sc-chat-open', !!on);
    },
    bindViewport() {
      if (typeof window === 'undefined') return;
      this._onVv = () => this.syncViewport();
      window.visualViewport?.addEventListener('resize', this._onVv);
      window.visualViewport?.addEventListener('scroll', this._onVv);
      window.addEventListener('resize', this._onVv);
    },
    unbindViewport() {
      if (typeof window === 'undefined') return;
      if (!this._onVv) return;
      window.visualViewport?.removeEventListener('resize', this._onVv);
      window.visualViewport?.removeEventListener('scroll', this._onVv);
      window.removeEventListener('resize', this._onVv);
      this._onVv = null;
      this.vvTop = 0;
      this.vvHeight = window.innerHeight;
      this.keyboardOpen = false;
    },
    syncViewport() {
      if (typeof window === 'undefined') return;
      const vv = window.visualViewport;
      if (vv) {
        this.vvTop = Math.max(0, vv.offsetTop || 0);
        this.vvHeight = Math.round(vv.height || window.innerHeight);
        // keyboard roughly open when visual height is clearly shorter than layout height
        this.keyboardOpen = vv.height < window.innerHeight - 80;
      } else {
        this.vvTop = 0;
        this.vvHeight = window.innerHeight;
        this.keyboardOpen = false;
      }
      if (this.view === 'thread') {
        this.$nextTick(() => this.scrollChat());
      }
    },
    blurActive() {
      const el = document.activeElement;
      if (el && typeof el.blur === 'function') el.blur();
    },
    onInputFocus() {
      this.syncViewport();
    },
    onComposerFocus() {
      this.syncViewport();
      this.$nextTick(() => {
        this.scrollChat();
        // iOS sometimes needs a second tick after keyboard animation
        setTimeout(() => {
          this.syncViewport();
          this.scrollChat();
        }, 280);
      });
    },
    onComposerBlur() {
      setTimeout(() => this.syncViewport(), 120);
    },
    onMsgsTouch() {
      // swipe / tap on messages dismisses keyboard
      if (this.keyboardOpen) this.blurActive();
    },
    openCreate() {
      this.stopPoll();
      this.createSubject = '';
      this.createMessage = '';
      this.view = 'create';
      this.$nextTick(() => {
        this.syncViewport();
        this.$refs.createSubjectEl?.focus?.();
      });
    },
    backToList() {
      this.blurActive();
      this.stopPoll();
      this.view = 'list';
      this.loadTickets();
    },
    async loadTickets() {
      this.loadingList = true;
      try {
        const res = await axios.get('/support-tickets/my');
        this.tickets = res.data?.data || [];
      } catch {
        this.tickets = [];
      } finally {
        this.loadingList = false;
      }
    },
    async createTicket() {
      if (!this.createSubject || !this.createMessage) return;
      this.creating = true;
      this.blurActive();
      try {
        const res = await axios.post('/support-tickets', {
          subject: this.createSubject,
          message: this.createMessage,
        });
        if (res.data?.success) {
          await this.loadTickets();
          this.openThread(res.data.data.id);
        } else {
          Swal.fire('Error', res.data?.message || 'Failed', 'error');
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed', 'error');
      } finally {
        this.creating = false;
      }
    },
    async openThread(id) {
      this.blurActive();
      this.view = 'thread';
      this.loadingThread = true;
      this.messages = [];
      this.activeTicket = null;
      this.replyText = '';
      this.$nextTick(() => this.syncViewport());
      try {
        const res = await axios.get(`/support-tickets/${id}`);
        if (res.data?.success) {
          this.activeTicket = res.data.data;
          this.messages = res.data.data.messages || [];
          this.$nextTick(() => this.scrollChat());
          this.startPoll();
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Could not open chat', 'error');
        this.backToList();
      } finally {
        this.loadingThread = false;
      }
    },
    scrollChat() {
      const el = this.$refs.chatBox;
      if (el) el.scrollTop = el.scrollHeight;
    },
    startPoll() {
      this.stopPoll();
      this.pollTimer = setInterval(() => this.pollMessages(), POLL_MS);
    },
    stopPoll() {
      if (this.pollTimer) {
        clearInterval(this.pollTimer);
        this.pollTimer = null;
      }
    },
    async pollMessages() {
      if (this.view !== 'thread' || !this.activeTicket) return;
      const afterId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
      try {
        const res = await axios.get(`/support-tickets/${this.activeTicket.id}/messages`, {
          params: { after_id: afterId },
        });
        const data = res.data?.data;
        if (!data) return;
        if (data.status) this.activeTicket.status = data.status;
        if ((data.messages || []).length) {
          this.messages = [...this.messages, ...data.messages];
          this.$nextTick(() => this.scrollChat());
        }
      } catch (_) {}
    },
    async sendReply() {
      if (!this.replyText || !this.activeTicket) return;
      this.sending = true;
      try {
        const res = await axios.post(`/support-tickets/${this.activeTicket.id}/reply`, {
          message: this.replyText,
        });
        if (res.data?.success) {
          this.messages.push(res.data.data);
          this.replyText = '';
          this.activeTicket.status = 'open';
          this.$nextTick(() => {
            this.scrollChat();
            this.$refs.replyInput?.focus?.();
          });
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed to send', 'error');
      } finally {
        this.sending = false;
      }
    },
    async closeTicket() {
      this.blurActive();
      const conf = await Swal.fire({
        title: 'Close chat?',
        showCancelButton: true,
        confirmButtonText: 'Close',
        confirmButtonColor: '#dc2626',
      });
      if (!conf.isConfirmed) return;
      try {
        await axios.post(`/support-tickets/${this.activeTicket.id}/close`);
        this.activeTicket.status = 'closed';
        this.stopPoll();
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed', 'error');
      }
    },
  },
};
</script>

<style scoped>
.sc {
  color: #0f172a;
}

.sc-home {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sc-intro h3 {
  margin: 0;
  font-size: 20px;
  font-weight: 800;
  letter-spacing: -0.02em;
}
.sc-intro p {
  margin: 4px 0 0;
  font-size: 13px;
  color: #64748b;
  font-weight: 500;
}

.sc-cta {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  height: 48px;
  border: none;
  border-radius: 12px;
  background: #2563eb;
  color: #fff;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
}
.sc-cta.solid { margin-top: 8px; }
.sc-cta:disabled { opacity: 0.5; }

.sc-list-head {
  font-size: 12px;
  font-weight: 700;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.sc-list {
  background: #fff;
  border: 1px solid #e8eef5;
  border-radius: 14px;
  overflow: hidden;
}

.sc-item {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 14px;
  border: none;
  border-bottom: 1px solid #f1f5f9;
  background: #fff;
  text-align: left;
  cursor: pointer;
}
.sc-item:last-child { border-bottom: none; }
.sc-item:active { background: #f8fafc; }

.sc-item-left {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  min-width: 0;
  flex: 1;
}
.sc-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  margin-top: 6px;
  flex-shrink: 0;
  background: #94a3b8;
}
.sc-dot.open { background: #f59e0b; }
.sc-dot.pending { background: #2563eb; }
.sc-dot.closed { background: #cbd5e1; }

.sc-item-title {
  font-size: 14px;
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.sc-item-sub {
  margin-top: 2px;
  font-size: 12px;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.sc-item-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
  flex-shrink: 0;
}
.sc-time {
  font-size: 11px;
  font-weight: 600;
  color: #94a3b8;
}
.sc-pill {
  font-size: 10px;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #64748b;
}
.sc-pill.open { background: #fff7ed; color: #c2410c; }
.sc-pill.pending { background: #eff6ff; color: #1d4ed8; }

.sc-contact {
  margin-top: 4px;
  padding: 12px;
  background: #fff;
  border: 1px solid #e8eef5;
  border-radius: 14px;
}
.sc-contact-label {
  font-size: 11px;
  font-weight: 700;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 10px;
}
.sc-contact-row {
  display: flex;
  gap: 8px;
}
.sc-contact-chip {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 40px;
  border-radius: 10px;
  font-size: 12px;
  font-weight: 700;
  text-decoration: none;
  transition: transform 0.12s ease, background 0.12s ease;
}
.sc-contact-chip:active {
  transform: scale(0.97);
}
.sc-contact-chip i {
  font-size: 13px;
}
.sc-contact-chip.is-call {
  background: #ecfdf5;
  color: #047857;
}
.sc-contact-chip.is-wa {
  background: #f0fdf4;
  color: #166534;
}
.sc-contact-chip.is-mail {
  background: #eff6ff;
  color: #1d4ed8;
}

.sc-state {
  padding: 28px 12px;
  text-align: center;
  color: #94a3b8;
  font-size: 13px;
}
.sc-state.grow {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>

<!-- Overlay must be unscoped (teleported to body) -->
<style>
html.sc-chat-open,
body.sc-chat-open {
  overflow: hidden !important;
  overscroll-behavior: none;
  touch-action: none;
}

body.sc-chat-open .bottom-app-bar {
  display: none !important;
}

.sc-overlay {
  position: fixed;
  left: 0;
  right: 0;
  z-index: 1200;
  display: flex;
  flex-direction: column;
  background: #f8fafc;
  /* height/top set via visualViewport inline style */
}

.sc-overlay .sc-screen {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
  height: 100%;
  background: #fff;
  overflow: hidden;
}

.sc-overlay .sc-chat {
  background: #f8fafc;
}

.sc-overlay .sc-top {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  padding-top: calc(10px + env(safe-area-inset-top, 0px));
  background: #fff;
  border-bottom: 1px solid #e8eef5;
  flex-shrink: 0;
}

.sc-overlay .sc-back {
  width: 36px;
  height: 36px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #fff;
  color: #334155;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.sc-overlay .sc-top-meta {
  flex: 1;
  min-width: 0;
}

.sc-overlay .sc-top-title {
  font-size: 15px;
  font-weight: 800;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sc-overlay .sc-top-sub {
  font-size: 11px;
  color: #64748b;
  font-weight: 600;
}

.sc-overlay .sc-close {
  border: none;
  background: #fef2f2;
  color: #dc2626;
  font-size: 12px;
  font-weight: 700;
  border-radius: 8px;
  padding: 8px 10px;
  flex-shrink: 0;
}

.sc-overlay .sc-create {
  background: #f8fafc;
}

.sc-overlay .sc-form {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
  background: #f8fafc;
}

.sc-overlay .sc-form-body {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  padding: 14px 14px 8px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.sc-overlay .sc-hint {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  padding: 12px 14px;
  background: #eff6ff;
  border: 1px solid #dbeafe;
  border-radius: 14px;
}

.sc-overlay .sc-hint > i {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #2563eb;
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 14px;
}

.sc-overlay .sc-hint strong {
  display: block;
  font-size: 13px;
  font-weight: 800;
  color: #0f172a;
}

.sc-overlay .sc-hint span {
  display: block;
  margin-top: 2px;
  font-size: 12px;
  color: #64748b;
  font-weight: 500;
  line-height: 1.35;
}

.sc-overlay .sc-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  background: #fff;
  border: 1px solid #e8eef5;
  border-radius: 14px;
  padding: 12px;
}

.sc-overlay .sc-field-grow {
  flex: 1;
  min-height: 160px;
}

.sc-overlay .sc-field label {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  font-weight: 700;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.sc-overlay .sc-field label em {
  font-style: normal;
  font-weight: 600;
  color: #cbd5e1;
  text-transform: none;
  letter-spacing: 0;
}

.sc-overlay .sc-form input,
.sc-overlay .sc-form textarea {
  width: 100%;
  border: none;
  border-radius: 0;
  padding: 0;
  font-size: 16px; /* prevents iOS zoom */
  font-weight: 600;
  color: #0f172a;
  background: transparent;
  outline: none;
  box-sizing: border-box;
}

.sc-overlay .sc-form textarea {
  flex: 1;
  min-height: 120px;
  resize: none;
  line-height: 1.45;
  font-weight: 500;
}

.sc-overlay .sc-form input::placeholder,
.sc-overlay .sc-form textarea::placeholder {
  color: #94a3b8;
  font-weight: 500;
}

.sc-overlay .sc-form-foot {
  flex-shrink: 0;
  padding: 10px 14px;
  padding-bottom: calc(10px + env(safe-area-inset-bottom, 0px));
  background: #fff;
  border-top: 1px solid #e8eef5;
}

.sc-overlay .sc-cta.solid {
  margin-top: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  height: 48px;
  border: none;
  border-radius: 12px;
  background: #2563eb;
  color: #fff;
  font-size: 15px;
  font-weight: 700;
}

.sc-overlay .sc-cta.solid:disabled {
  opacity: 0.45;
}

.sc-overlay .sc-msgs {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
  padding: 14px 12px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.sc-overlay .sc-msg {
  max-width: 82%;
  display: flex;
  flex-direction: column;
}

.sc-overlay .sc-msg.me {
  align-self: flex-end;
  align-items: flex-end;
}

.sc-overlay .sc-msg.them {
  align-self: flex-start;
  align-items: flex-start;
}

.sc-overlay .sc-bubble {
  padding: 10px 12px;
  border-radius: 14px;
  font-size: 15px;
  line-height: 1.4;
  white-space: pre-wrap;
  word-break: break-word;
}

.sc-overlay .sc-msg.me .sc-bubble {
  background: #2563eb;
  color: #fff;
  border-bottom-right-radius: 4px;
}

.sc-overlay .sc-msg.them .sc-bubble {
  background: #fff;
  color: #0f172a;
  border: 1px solid #e2e8f0;
  border-bottom-left-radius: 4px;
}

.sc-overlay .sc-meta {
  margin-top: 3px;
  font-size: 10px;
  color: #94a3b8;
  font-weight: 600;
}

.sc-overlay .sc-bar {
  display: flex;
  gap: 8px;
  padding: 10px 12px;
  padding-bottom: calc(10px + env(safe-area-inset-bottom, 0px));
  background: #fff;
  border-top: 1px solid #e8eef5;
  flex-shrink: 0;
}

.sc-overlay .sc-bar.closed {
  justify-content: center;
  color: #94a3b8;
  font-size: 12px;
  font-weight: 700;
}

.sc-overlay .sc-bar input {
  flex: 1;
  height: 44px;
  border: 1px solid #dbe3ee;
  border-radius: 22px;
  padding: 0 14px;
  font-size: 16px; /* prevents iOS zoom on focus */
  font-weight: 600;
  outline: none;
  background: #f8fafc;
  min-width: 0;
}

.sc-overlay .sc-bar input:focus {
  border-color: #2563eb;
  background: #fff;
}

.sc-overlay .sc-bar button {
  width: 44px;
  height: 44px;
  border: none;
  border-radius: 50%;
  background: #2563eb;
  color: #fff;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.sc-overlay .sc-bar button:disabled {
  opacity: 0.4;
}

.sc-overlay .sc-state {
  padding: 28px 12px;
  text-align: center;
  color: #94a3b8;
  font-size: 13px;
}

.sc-overlay .sc-state.grow {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>
