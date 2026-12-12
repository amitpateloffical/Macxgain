<template>
  <div class="gt-atk">
    <header class="gt-atk-hero">
      <div>
        <div class="gt-atk-eyebrow">ADMINISTRATION • HELP DESK</div>
        <h1>Support Tickets</h1>
        <p>User tickets ka inbox — open karke reply / close karo</p>
      </div>
      <button type="button" class="gt-atk-refresh" :disabled="loading" @click="loadTickets">
        <i class="fas fa-rotate" :class="{ 'fa-spin': loading }"></i>
        Refresh
      </button>
    </header>

    <div class="gt-atk-kpis">
      <div class="gt-atk-kpi"><small>Total</small><strong>{{ tickets.length }}</strong></div>
      <div class="gt-atk-kpi is-amber"><small>Open</small><strong>{{ countStatus('open') }}</strong></div>
      <div class="gt-atk-kpi is-blue"><small>Pending</small><strong>{{ countStatus('pending') }}</strong></div>
      <div class="gt-atk-kpi is-slate"><small>Closed</small><strong>{{ countStatus('closed') }}</strong></div>
    </div>

    <div class="gt-atk-layout">
      <!-- Inbox -->
      <section class="gt-atk-inbox">
        <div class="gt-atk-toolbar">
          <div class="gt-atk-pills">
            <button
              v-for="tab in statusTabs"
              :key="tab.id"
              type="button"
              class="gt-atk-pill"
              :class="{ active: statusFilter === tab.id }"
              @click="statusFilter = tab.id"
            >{{ tab.label }}</button>
          </div>
          <div class="gt-atk-search">
            <i class="fas fa-search"></i>
            <input v-model.trim="searchQuery" type="text" placeholder="Search name, email, subject..." />
          </div>
        </div>

        <div v-if="loading" class="gt-atk-empty"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
        <div v-else-if="!filteredTickets.length" class="gt-atk-empty">
          <i class="fas fa-inbox"></i>
          <h4>No tickets</h4>
          <p>Filter clear karke try karo</p>
        </div>
        <div v-else class="gt-atk-list">
          <button
            v-for="t in filteredTickets"
            :key="t.id"
            type="button"
            class="gt-atk-row"
            :class="{ active: activeId === t.id }"
            @click="openTicket(t.id)"
          >
            <div class="gt-atk-row-top">
              <strong>{{ t.user?.name || 'User' }}</strong>
              <span class="gt-atk-status" :class="'is-' + t.status">{{ t.status }}</span>
            </div>
            <div class="gt-atk-subject">{{ t.subject }}</div>
            <div class="gt-atk-preview">
              {{ t.latest_message?.body || 'No messages' }}
            </div>
            <div class="gt-atk-time">#{{ t.id }} · {{ formatTime(t.last_message_at || t.created_at) }}</div>
          </button>
        </div>
      </section>

      <!-- Thread -->
      <section class="gt-atk-thread">
        <div v-if="!activeId" class="gt-atk-empty tall">
          <i class="fas fa-comments"></i>
          <h4>Select a ticket</h4>
          <p>Left se ticket choose karo</p>
        </div>
        <template v-else>
          <div class="gt-atk-thread-head">
            <div>
              <h3>{{ activeTicket?.subject || '...' }}</h3>
              <p>
                #{{ activeTicket?.id }}
                · {{ activeTicket?.user?.name }}
                · {{ activeTicket?.user?.email }}
                <template v-if="activeTicket?.user?.phone"> · {{ activeTicket.user.phone }}</template>
              </p>
            </div>
            <div class="gt-atk-thread-actions">
              <button
                v-if="activeTicket?.status === 'closed'"
                type="button"
                class="gt-atk-btn is-blue"
                @click="reopenTicket"
              >Reopen</button>
              <button
                v-else
                type="button"
                class="gt-atk-btn is-red"
                @click="closeTicket"
              >Close</button>
            </div>
          </div>

          <div v-if="loadingThread" class="gt-atk-empty"><i class="fas fa-spinner fa-spin"></i></div>
          <div v-else ref="chatBox" class="gt-atk-chat">
            <div
              v-for="m in messages"
              :key="m.id"
              class="gt-atk-bubble"
              :class="m.sender_role === 'admin' ? 'is-me' : 'is-them'"
            >
              <div class="gt-atk-bubble-meta">
                {{ m.sender_role === 'admin' ? (m.sender_name || 'Admin') : (m.sender_name || 'User') }}
                · {{ formatTime(m.created_at) }}
              </div>
              <div class="gt-atk-bubble-body">{{ m.body }}</div>
            </div>
          </div>

          <form v-if="activeTicket?.status !== 'closed'" class="gt-atk-composer" @submit.prevent="sendReply">
            <textarea
              v-model.trim="replyText"
              rows="2"
              maxlength="5000"
              placeholder="Type admin reply..."
              :disabled="sending"
              @keydown.enter.exact.prevent="sendReply"
            ></textarea>
            <button type="submit" :disabled="sending || !replyText">
              <i class="fas" :class="sending ? 'fa-spinner fa-spin' : 'fa-paper-plane'"></i>
              Send
            </button>
          </form>
          <div v-else class="gt-atk-closed">Ticket closed — reopen to reply.</div>
        </template>
      </section>
    </div>
  </div>
</template>

<script>
import axios from '@axios';
import Swal from 'sweetalert2';

const POLL_MS = 9000;

export default {
  name: 'SupportTickets',
  data() {
    return {
      loading: false,
      tickets: [],
      statusFilter: '',
      searchQuery: '',
      statusTabs: [
        { id: '', label: 'All' },
        { id: 'open', label: 'Open' },
        { id: 'pending', label: 'Pending' },
        { id: 'closed', label: 'Closed' },
      ],
      activeId: null,
      activeTicket: null,
      messages: [],
      loadingThread: false,
      replyText: '',
      sending: false,
      pollTimer: null,
    };
  },
  computed: {
    filteredTickets() {
      const q = (this.searchQuery || '').toLowerCase();
      return (this.tickets || []).filter((t) => {
        if (this.statusFilter && t.status !== this.statusFilter) return false;
        if (!q) return true;
        return (
          (t.subject || '').toLowerCase().includes(q) ||
          (t.user?.name || '').toLowerCase().includes(q) ||
          (t.user?.email || '').toLowerCase().includes(q) ||
          (t.user?.phone || '').toLowerCase().includes(q) ||
          String(t.id).includes(q)
        );
      });
    },
  },
  mounted() {
    this.loadTickets();
  },
  beforeUnmount() {
    this.stopPoll();
  },
  methods: {
    countStatus(st) {
      return (this.tickets || []).filter((t) => t.status === st).length;
    },
    formatTime(iso) {
      if (!iso) return '-';
      try {
        return new Date(iso).toLocaleString('en-IN', {
          day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit',
        });
      } catch {
        return '-';
      }
    },
    async loadTickets() {
      this.loading = true;
      try {
        const res = await axios.get('/admin/support-tickets');
        this.tickets = res.data?.data || [];
      } catch (e) {
        this.tickets = [];
        Swal.fire('Error', e?.response?.data?.message || 'Failed to load tickets', 'error');
      } finally {
        this.loading = false;
      }
    },
    async openTicket(id) {
      this.activeId = id;
      this.loadingThread = true;
      this.messages = [];
      this.activeTicket = null;
      this.replyText = '';
      this.stopPoll();
      try {
        const res = await axios.get(`/support-tickets/${id}`);
        if (res.data?.success) {
          this.activeTicket = res.data.data;
          this.messages = res.data.data.messages || [];
          this.$nextTick(() => this.scrollChat());
          this.startPoll();
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Could not open ticket', 'error');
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
      if (!this.activeId || !this.activeTicket) return;
      const afterId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
      try {
        const res = await axios.get(`/support-tickets/${this.activeId}/messages`, {
          params: { after_id: afterId },
        });
        const data = res.data?.data;
        if (!data) return;
        if (data.status && this.activeTicket) this.activeTicket.status = data.status;
        const incoming = data.messages || [];
        if (incoming.length) {
          this.messages = [...this.messages, ...incoming];
          this.$nextTick(() => this.scrollChat());
          // refresh list preview quietly
          this.loadTickets();
        }
      } catch (_) {}
    },
    async sendReply() {
      if (!this.replyText || !this.activeId) return;
      this.sending = true;
      try {
        const res = await axios.post(`/support-tickets/${this.activeId}/reply`, {
          message: this.replyText,
        });
        if (res.data?.success) {
          this.messages.push(res.data.data);
          this.replyText = '';
          if (this.activeTicket) this.activeTicket.status = 'pending';
          this.$nextTick(() => this.scrollChat());
          this.loadTickets();
        } else {
          Swal.fire('Error', res.data?.message || 'Failed', 'error');
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed to send reply', 'error');
      } finally {
        this.sending = false;
      }
    },
    async closeTicket() {
      const conf = await Swal.fire({
        title: 'Close ticket?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Close',
      });
      if (!conf.isConfirmed) return;
      try {
        await axios.post(`/support-tickets/${this.activeId}/close`);
        if (this.activeTicket) this.activeTicket.status = 'closed';
        this.stopPoll();
        this.loadTickets();
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Closed', timer: 1200, showConfirmButton: false });
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed', 'error');
      }
    },
    async reopenTicket() {
      try {
        await axios.post(`/support-tickets/${this.activeId}/reopen`);
        if (this.activeTicket) this.activeTicket.status = 'open';
        this.startPoll();
        this.loadTickets();
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Reopened', timer: 1200, showConfirmButton: false });
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed', 'error');
      }
    },
  },
};
</script>

<style scoped>
.gt-atk {
  padding: 24px;
  background: #f4f7fc;
  min-height: 100vh;
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
}
.gt-atk-hero {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
  padding: 22px 24px;
  border-radius: 20px;
  background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%);
  color: #fff;
  margin-bottom: 16px;
  box-shadow: 0 12px 28px rgba(37, 99, 235, 0.22);
}
.gt-atk-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.9px;
  color: #bfdbfe;
  margin-bottom: 4px;
}
.gt-atk-hero h1 { margin: 0 0 4px; font-size: 24px; font-weight: 800; }
.gt-atk-hero p { margin: 0; font-size: 13.5px; color: #dbeafe; }
.gt-atk-refresh {
  border: none;
  border-radius: 12px;
  background: #fff;
  color: #1d4ed8;
  font-weight: 800;
  padding: 11px 14px;
  display: inline-flex;
  gap: 8px;
  align-items: center;
  cursor: pointer;
}
.gt-atk-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
  margin-bottom: 14px;
}
.gt-atk-kpi {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 12px 14px;
}
.gt-atk-kpi small {
  display: block;
  font-size: 11px;
  font-weight: 800;
  color: #64748b;
  text-transform: uppercase;
}
.gt-atk-kpi strong { font-size: 22px; font-weight: 800; color: #0f172a; }
.gt-atk-kpi.is-amber strong { color: #b45309; }
.gt-atk-kpi.is-blue strong { color: #2563eb; }
.gt-atk-kpi.is-slate strong { color: #64748b; }

.gt-atk-layout {
  display: grid;
  grid-template-columns: minmax(280px, 380px) 1fr;
  gap: 14px;
  min-height: 620px;
}
.gt-atk-inbox,
.gt-atk-thread {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  min-height: 620px;
}
.gt-atk-toolbar { padding: 12px; border-bottom: 1px solid #e2e8f0; }
.gt-atk-pills { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
.gt-atk-pill {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 999px;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 800;
  color: #64748b;
  cursor: pointer;
}
.gt-atk-pill.active { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
.gt-atk-search {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 0 12px;
  height: 40px;
}
.gt-atk-search i { color: #94a3b8; }
.gt-atk-search input {
  border: none;
  background: transparent;
  outline: none;
  width: 100%;
  font-size: 13px;
  font-weight: 600;
}
.gt-atk-list { overflow-y: auto; flex: 1; }
.gt-atk-row {
  width: 100%;
  text-align: left;
  border: none;
  border-bottom: 1px solid #f1f5f9;
  background: #fff;
  padding: 12px 14px;
  cursor: pointer;
}
.gt-atk-row:hover { background: #f8fafc; }
.gt-atk-row.active { background: #eff6ff; }
.gt-atk-row-top {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 4px;
}
.gt-atk-row-top strong { font-size: 13.5px; color: #0f172a; }
.gt-atk-status {
  font-size: 10.5px;
  font-weight: 800;
  text-transform: uppercase;
  padding: 2px 7px;
  border-radius: 999px;
}
.gt-atk-status.is-open { background: #fef3c7; color: #b45309; }
.gt-atk-status.is-pending { background: #dbeafe; color: #1d4ed8; }
.gt-atk-status.is-closed { background: #f1f5f9; color: #64748b; }
.gt-atk-subject { font-size: 13px; font-weight: 800; color: #1e293b; margin-bottom: 2px; }
.gt-atk-preview {
  font-size: 12px;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.gt-atk-time { margin-top: 4px; font-size: 11px; color: #94a3b8; font-weight: 600; }

.gt-atk-thread-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-bottom: 1px solid #e2e8f0;
}
.gt-atk-thread-head h3 { margin: 0 0 4px; font-size: 16px; font-weight: 800; }
.gt-atk-thread-head p { margin: 0; font-size: 12.5px; color: #64748b; }
.gt-atk-btn {
  border: none;
  border-radius: 10px;
  padding: 8px 12px;
  font-size: 12.5px;
  font-weight: 800;
  cursor: pointer;
}
.gt-atk-btn.is-red { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.gt-atk-btn.is-blue { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
.gt-atk-chat {
  flex: 1;
  overflow-y: auto;
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  background: #f8fafc;
}
.gt-atk-bubble {
  max-width: 78%;
  padding: 10px 12px;
  border-radius: 14px;
  font-size: 13.5px;
  line-height: 1.4;
}
.gt-atk-bubble.is-me {
  align-self: flex-end;
  background: #2563eb;
  color: #fff;
}
.gt-atk-bubble.is-them {
  align-self: flex-start;
  background: #fff;
  border: 1px solid #e2e8f0;
  color: #0f172a;
}
.gt-atk-bubble-meta { font-size: 10.5px; font-weight: 700; opacity: 0.75; margin-bottom: 4px; }
.gt-atk-bubble-body { white-space: pre-wrap; word-break: break-word; }
.gt-atk-composer {
  display: flex;
  gap: 10px;
  padding: 12px;
  border-top: 1px solid #e2e8f0;
  background: #fff;
}
.gt-atk-composer textarea {
  flex: 1;
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 10px 12px;
  font-size: 14px;
  font-weight: 600;
  resize: none;
  outline: none;
}
.gt-atk-composer button {
  border: none;
  border-radius: 12px;
  background: #2563eb;
  color: #fff;
  font-weight: 800;
  padding: 0 16px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}
.gt-atk-composer button:disabled { opacity: 0.5; }
.gt-atk-closed {
  padding: 14px;
  text-align: center;
  color: #94a3b8;
  font-weight: 700;
  font-size: 13px;
  border-top: 1px solid #e2e8f0;
}
.gt-atk-empty {
  padding: 40px 16px;
  text-align: center;
  color: #64748b;
}
.gt-atk-empty.tall { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; }
.gt-atk-empty i { font-size: 28px; color: #94a3b8; margin-bottom: 8px; }
.gt-atk-empty h4 { margin: 0 0 4px; color: #0f172a; }

@media (max-width: 960px) {
  .gt-atk { padding: 14px; }
  .gt-atk-layout { grid-template-columns: 1fr; }
  .gt-atk-kpis { grid-template-columns: repeat(2, 1fr); }
  .gt-atk-inbox { min-height: 360px; }
  .gt-atk-thread { min-height: 480px; }
}
</style>
