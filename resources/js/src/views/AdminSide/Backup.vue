<template>
  <div class="mg-bk-page">
    <!-- Header Section -->
    <div class="mg-bk-head">
      <div>
        <div class="mg-eyebrow">ADMIN • DATA PROTECTION</div>
        <h1 class="mg-title">Backup Management</h1>
        <p class="mg-subtitle">Create, download, and restore database or system snapshots</p>
      </div>
      <div class="mg-head-actions">
        <button class="mg-btn-refresh" type="button" @click="refreshBackups" :disabled="loading">
          <svg :class="{ 'is-spinning': loading }" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          <span>{{ loading ? 'Refreshing...' : 'Refresh' }}</span>
        </button>
        <button class="mg-btn-primary" type="button" @click="showBackupModal = true" :disabled="creatingBackup">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
          <span>{{ creatingBackup ? 'Creating...' : 'Create Backup' }}</span>
        </button>
      </div>
    </div>

    <!-- Mobile Navigation Component -->
    <AdminMobileNav />

    <!-- KPI Status Cards -->
    <div class="mg-kpi-grid">
      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Database Backups</span>
          <span class="mg-kpi-icon is-emerald">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-emerald">{{ backupStats.database }}</div>
        <div class="mg-kpi-hint">SQL snapshots stored</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">File Backups</span>
          <span class="mg-kpi-icon is-cyan">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ backupStats.files }}</div>
        <div class="mg-kpi-hint">Archived uploads &amp; assets</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Last Backup</span>
          <span class="mg-kpi-icon is-amber">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-sm-val">{{ lastBackupTime }}</div>
        <div class="mg-kpi-hint">Most recent snapshot</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Storage Used</span>
          <span class="mg-kpi-icon is-slate">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ storageUsed }}</div>
        <div class="mg-kpi-hint">Disk space consumed</div>
      </div>
    </div>

    <!-- Recent Backups -->
    <div class="mg-panel">
      <div class="mg-panel-head">
        <div>
          <h2>Recent Backups</h2>
          <span class="mg-panel-count">{{ backups.length }} snapshot{{ backups.length === 1 ? '' : 's' }} available</span>
        </div>
      </div>

      <div v-if="backups.length > 0" class="mg-backup-list">
        <div class="mg-backup-row" v-for="backup in backups" :key="backup.id">
          <div class="mg-backup-left">
            <div class="mg-backup-icon">
              <svg v-if="backup.type === 'database'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
              <svg v-else-if="backup.type === 'files'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>
              <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/></svg>
            </div>
            <div class="mg-backup-info">
              <div class="mg-backup-name-row">
                <h4>{{ backup.name }}</h4>
                <span class="mg-status-pill" :class="'is-' + backup.status">
                  <span class="mg-status-dot"></span>
                  {{ backup.status }}
                </span>
              </div>
              <p class="mg-backup-desc">{{ backup.description }}</p>
              <div class="mg-backup-meta">
                <span class="mg-mono">{{ backup.size }}</span>
                <span>•</span>
                <span>{{ formatDate(backup.created_at) }}</span>
              </div>
            </div>
          </div>

          <div class="mg-backup-actions">
            <button
              type="button"
              class="mg-act-btn is-download"
              @click="downloadBackup(backup.id)"
              :disabled="backup.status !== 'completed'"
              title="Download Backup"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              <span>Download</span>
            </button>
            <button
              type="button"
              class="mg-act-btn is-restore"
              @click="restoreBackup(backup.id)"
              :disabled="backup.status !== 'completed'"
              title="Restore Backup"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
              <span>Restore</span>
            </button>
            <button
              type="button"
              class="mg-act-btn is-delete"
              @click="deleteBackup(backup.id)"
              title="Delete Backup"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
            </button>
          </div>
        </div>
      </div>

      <div v-else class="mg-empty-state">
        <div class="mg-empty-icon">
          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
        </div>
        <h3>No Backups Found</h3>
        <p>Create your first snapshot to protect database and user files.</p>
        <button class="mg-btn-primary" type="button" @click="showBackupModal = true">
          Create First Backup
        </button>
      </div>
    </div>

    <!-- Create Backup Modal -->
    <div v-if="showBackupModal" class="mg-modal-overlay" @click.self="closeBackupModal">
      <div class="mg-modal-card">
        <div class="mg-modal-head">
          <div>
            <h3>Create New Backup</h3>
            <p>Select the snapshot type to generate</p>
          </div>
          <button type="button" class="mg-modal-close" @click="closeBackupModal">&times;</button>
        </div>

        <div class="mg-modal-body">
          <div class="mg-option-grid">
            <button
              type="button"
              class="mg-option-card"
              :class="{ 'is-active': selectedBackupType === 'database' }"
              @click="selectBackupType('database')"
            >
              <div class="mg-opt-icon is-emerald">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
              </div>
              <h4>Database Backup</h4>
              <p>All SQL tables, users &amp; transaction ledgers</p>
              <ul class="mg-opt-list">
                <li>✓ All database tables</li>
                <li>✓ User &amp; KYC records</li>
                <li>✓ Wallet &amp; order history</li>
              </ul>
            </button>

            <button
              type="button"
              class="mg-option-card"
              :class="{ 'is-active': selectedBackupType === 'files' }"
              @click="selectBackupType('files')"
            >
              <div class="mg-opt-icon is-cyan">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>
              </div>
              <h4>File Backup</h4>
              <p>Uploaded receipts, KYC images &amp; documents</p>
              <ul class="mg-opt-list">
                <li>✓ User uploads</li>
                <li>✓ Payment receipts</li>
                <li>✓ Stored media</li>
              </ul>
            </button>

            <button
              type="button"
              class="mg-option-card"
              :class="{ 'is-active': selectedBackupType === 'full' }"
              @click="selectBackupType('full')"
            >
              <div class="mg-opt-icon is-amber">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/></svg>
              </div>
              <h4>Full System Backup</h4>
              <p>Complete archive of database, files &amp; config</p>
              <ul class="mg-opt-list">
                <li>✓ Database snapshot</li>
                <li>✓ All uploaded files</li>
                <li>✓ App configuration</li>
              </ul>
            </button>
          </div>
        </div>

        <div class="mg-modal-foot">
          <button type="button" class="mg-btn-ghost" @click="closeBackupModal">Cancel</button>
          <button type="button" class="mg-btn-primary" @click="confirmCreateBackup" :disabled="creatingBackup">
            <span>{{ creatingBackup ? 'Creating...' : 'Create Backup' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Toast Notifications -->
    <div class="mg-toast-stack">
      <div
        v-for="toast in toasts"
        :key="toast.id"
        :class="['mg-toast', `is-${toast.type}`]"
        @click="removeToast(toast.id)"
      >
        <span>{{ toast.message }}</span>
        <button type="button" class="mg-toast-x" @click.stop="removeToast(toast.id)">&times;</button>
      </div>
    </div>
  </div>
</template>

<script>
import AdminMobileNav from '../../components/AdminMobileNav.vue';

export default {
  name: 'Backup',
  components: {
    AdminMobileNav
  },
  data() {
    return {
      loading: false,
      creatingBackup: false,
      showBackupModal: false,
      selectedBackupType: 'database',
      backupStats: {
        database: 0,
        files: 0,
        lastBackup: null,
        totalSize: '0 B'
      },
      backups: [],
      toasts: []
    }
  },
  computed: {
    lastBackupTime() {
      if (this.backupStats.lastBackup) {
        return new Date(this.backupStats.lastBackup).toLocaleString();
      }
      return 'Never';
    },
    storageUsed() {
      return this.backupStats.totalSize || '0 B';
    }
  },
  mounted() {
    this.loadBackupData();
    // Add ESC key listener
    document.addEventListener('keydown', this.handleKeydown);
  },
  beforeUnmount() {
    // Remove ESC key listener
    document.removeEventListener('keydown', this.handleKeydown);
  },
  methods: {
    getApiBaseUrl() {
      // For production, we need to use the same domain as the frontend
      // since API routes might not be properly configured on production server
      return window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' 
        ? '' 
        : 'https://macxgain.com';
    },
    
    async makeApiCall(endpoint, options = {}) {
      const token = localStorage.getItem('access_token');
      const defaultHeaders = {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      };
      
      const requestOptions = {
        ...options,
        headers: { ...defaultHeaders, ...options.headers }
      };
      
      // Try production API first
      try {
        const response = await fetch(`${this.getApiBaseUrl()}${endpoint}`, requestOptions);
        
        // Check if response is HTML (API not configured)
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('text/html')) {
          throw new Error('API_NOT_CONFIGURED');
        }
        
        return response;
      } catch (error) {
        // If production API fails, show proper error message
        if (window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1' && error.message === 'API_NOT_CONFIGURED') {
          throw new Error('Backup API is not configured on the production server. Please contact administrator to set up backup functionality.');
        }
        throw error;
      }
    },
    
    async loadBackupData() {
      this.loading = true;
      try {
        const token = localStorage.getItem('access_token');
        
        if (!token) {
          throw new Error('No authentication token found. Please login again.');
        }

        const response = await this.makeApiCall('/api/backups', {
          method: 'GET'
        });

        if (!response.ok) {
          if (response.status === 401) {
            // Handle authentication error
            localStorage.removeItem('access_token');
            localStorage.removeItem('userData');
            alert('Session expired. Please login again.');
            window.location.href = '/login';
            return;
          }
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
          const responseText = await response.text();
          console.error('Non-JSON response:', responseText);
          
          // Check if it's HTML response (likely API routes not configured)
          if (responseText.includes('<!DOCTYPE html>') || responseText.includes('<html')) {
            throw new Error('API routes are not properly configured on the server. Please contact administrator to set up backup API endpoints.');
          }
          
          throw new Error(`Server returned non-JSON response (${response.status}): ${responseText.substring(0, 100)}...`);
        }

        const data = await response.json();
        
        if (data.success) {
          this.backups = data.backups;
          this.backupStats = data.stats;
        } else {
          throw new Error(data.message || 'Failed to load backup data');
        }
      } catch (error) {
        console.error('Error loading backup data:', error);
        
        // Handle JSON parsing errors specifically
        if (error.message.includes('Unexpected token') || error.message.includes('JSON')) {
          alert('Error: Server returned invalid response. Please check your authentication and try again.');
        } else {
          alert('Error loading backup data: ' + error.message);
        }
      } finally {
        this.loading = false;
      }
    },
    
    selectBackupType(type) {
      this.selectedBackupType = type;
    },
    
    closeBackupModal() {
      this.showBackupModal = false;
    },
    
    handleKeydown(event) {
      // Close modal on ESC key press
      if (event.key === 'Escape' && this.showBackupModal) {
        this.closeBackupModal();
      }
    },
    
    async confirmCreateBackup() {
      await this.createBackup();
      this.closeBackupModal();
    },
    
    async createBackup() {
      this.creatingBackup = true;
      try {
        const response = await this.makeApiCall('/api/backups/create', {
          method: 'POST',
          body: JSON.stringify({
            type: this.selectedBackupType
          })
        });

        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();
        
        if (data.success) {
          this.showToast('Backup created successfully!', 'success');
          // Refresh the backup list
          await this.loadBackupData();
        } else {
          throw new Error(data.message || 'Failed to create backup');
        }
      } catch (error) {
        console.error('Error creating backup:', error);
        this.showToast('Error creating backup: ' + error.message, 'error');
      } finally {
        this.creatingBackup = false;
      }
    },
    
    async refreshBackups() {
      await this.loadBackupData();
    },
    
    getBackupIcon(type) {
      const icons = {
        database: 'fa-solid fa-database',
        files: 'fa-solid fa-file-archive',
        full: 'fa-solid fa-server'
      };
      return icons[type] || 'fa-solid fa-file';
    },
    
    formatDate(dateString) {
      return new Date(dateString).toLocaleString();
    },
    
    async downloadBackup(backupId) {
      try {
        const response = await this.makeApiCall(`/api/backups/${backupId}/download`, {
          method: 'GET',
          headers: {
            'Accept': 'application/octet-stream'
          }
        });

        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        // Get filename from response headers
        const contentDisposition = response.headers.get('content-disposition');
        let filename = 'backup';
        
        if (contentDisposition) {
          // Try different patterns to extract filename
          let filenameMatch = contentDisposition.match(/filename="(.+)"/);
          if (!filenameMatch) {
            filenameMatch = contentDisposition.match(/filename=([^;]+)/);
          }
          if (!filenameMatch) {
            filenameMatch = contentDisposition.match(/filename=(.+)/);
          }
          
          if (filenameMatch) {
            filename = filenameMatch[1].trim();
          }
        }
        
        // If still no proper filename, use backup data
        if (filename === 'backup' || !filename.includes('.')) {
          const backup = this.backups.find(b => b.id === backupId);
          if (backup) {
            filename = backup.filename || backup.name;
          }
        }

        // Create blob and download
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
        
        this.showToast('Backup downloaded successfully!', 'success');
      } catch (error) {
        console.error('Error downloading backup:', error);
        this.showToast('Error downloading backup: ' + error.message, 'error');
      }
    },
    
    async restoreBackup(backupId) {
      const backup = this.backups.find(b => b.id === backupId);
      if (backup) {
        if (confirm(`Are you sure you want to restore backup: ${backup.name}? This will overwrite current data.`)) {
          try {
            const token = localStorage.getItem('access_token');
            const response = await this.makeApiCall(`/api/backups/${backupId}/restore`, {
              method: 'POST'
            });

            if (!response.ok) {
              throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
              this.showToast('Backup restored successfully!', 'success');
            } else {
              throw new Error(data.message || 'Failed to restore backup');
            }
          } catch (error) {
            console.error('Error restoring backup:', error);
            this.showToast('Error restoring backup: ' + error.message, 'error');
          }
        }
      }
    },
    
    async deleteBackup(backupId) {
      const backup = this.backups.find(b => b.id === backupId);
      if (backup) {
        if (confirm(`Are you sure you want to delete backup: ${backup.name}?`)) {
          try {
            const token = localStorage.getItem('access_token');
            const response = await this.makeApiCall(`/api/backups/${backupId}`, {
              method: 'DELETE'
            });

            if (!response.ok) {
              throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
              this.showToast('Backup deleted successfully!', 'success');
              // Refresh the backup list
              await this.loadBackupData();
            } else {
              throw new Error(data.message || 'Failed to delete backup');
            }
          } catch (error) {
            console.error('Error deleting backup:', error);
            this.showToast('Error deleting backup: ' + error.message, 'error');
          }
        }
      }
    },
    
    showToast(message, type = 'info') {
      const toast = {
        id: Date.now(),
        message,
        type,
        visible: true
      };
      
      this.toasts.push(toast);
      
      // Auto remove after 5 seconds
      setTimeout(() => {
        this.removeToast(toast.id);
      }, 5000);
    },
    
    removeToast(id) {
      const index = this.toasts.findIndex(toast => toast.id === id);
      if (index > -1) {
        this.toasts.splice(index, 1);
      }
    },
    
    getToastIcon(type) {
      const icons = {
        success: 'fa-solid fa-check-circle',
        error: 'fa-solid fa-exclamation-circle',
        warning: 'fa-solid fa-exclamation-triangle',
        info: 'fa-solid fa-info-circle'
      };
      return icons[type] || icons.info;
    }
    
  }
};
</script>

<style scoped>
/* ===== Obsidian Institutional Theme ===== */
.mg-bk-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --bg-deep: #080b12;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --cyan: #38bdf8;
  --amber: #fbbf24;
  --rose: #fb7185;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 72px;
  box-sizing: border-box;
  -webkit-font-smoothing: antialiased;
}

.mg-bk-page *,
.mg-bk-page *::before,
.mg-bk-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-variant-numeric: tabular-nums;
}

.mg-bk-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 26px;
}

.mg-eyebrow {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--accent);
  margin-bottom: 6px;
}

.mg-title {
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
  margin: 0 0 4px;
  color: #ffffff;
}

.mg-subtitle {
  font-size: 14.5px;
  color: var(--text-secondary);
  margin: 0;
}

.mg-head-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 10px;
  background: var(--accent);
  color: #03150e;
  border: none;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-primary:hover:not(:disabled) {
  background: #1ff0a8;
  transform: translateY(-1px);
}

.mg-btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.mg-btn-refresh,
.mg-btn-ghost {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 16px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid var(--border-strong);
  color: #e2e8f0;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-refresh:hover:not(:disabled),
.mg-btn-ghost:hover {
  border-color: var(--accent);
  color: var(--accent);
  background: rgba(0, 229, 153, 0.08);
}

.is-spinning {
  animation: mgSpin 0.8s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

/* KPI Grid */
.mg-kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.mg-kpi-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 20px 22px;
}

.mg-kpi-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.mg-kpi-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
}

.mg-kpi-icon {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-kpi-icon.is-emerald { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-kpi-icon.is-cyan { background: rgba(56, 189, 248, 0.14); color: var(--cyan); }
.mg-kpi-icon.is-amber { background: rgba(245, 158, 11, 0.14); color: var(--amber); }
.mg-kpi-icon.is-slate { background: rgba(148, 163, 184, 0.14); color: #cbd5e1; }

.mg-kpi-val {
  font-family: "JetBrains Mono", monospace;
  font-size: 28px;
  font-weight: 700;
  color: #ffffff;
  line-height: 1.2;
  margin-bottom: 4px;
}

.mg-kpi-val.is-emerald { color: var(--accent); }
.mg-kpi-val.is-sm-val { font-size: 16px; padding-top: 6px; padding-bottom: 6px; }

.mg-kpi-hint {
  font-size: 12px;
  color: var(--text-muted);
}

/* Panel */
.mg-panel {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  overflow: hidden;
}

.mg-panel-head {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border-subtle);
}

.mg-panel-head h2 {
  font-size: 16.5px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 2px;
}

.mg-panel-count {
  font-size: 12.5px;
  color: var(--text-muted);
}

.mg-backup-list {
  display: flex;
  flex-direction: column;
}

.mg-backup-row {
  padding: 18px 22px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
  transition: background 0.2s ease;
}

.mg-backup-row:last-child {
  border-bottom: none;
}

.mg-backup-row:hover {
  background: rgba(255, 255, 255, 0.02);
}

.mg-backup-left {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.mg-backup-icon {
  width: 42px;
  height: 42px;
  border-radius: 11px;
  background: rgba(0, 229, 153, 0.1);
  border: 1px solid rgba(0, 229, 153, 0.24);
  color: var(--accent);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.mg-backup-name-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 4px;
}

.mg-backup-name-row h4 {
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
  margin: 0;
}

.mg-backup-desc {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0 0 6px;
}

.mg-backup-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  color: var(--text-muted);
}

.mg-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 700;
  text-transform: capitalize;
  padding: 3px 9px;
  border-radius: 999px;
}

.mg-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.mg-status-pill.is-completed { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-status-pill.is-pending,
.mg-status-pill.is-processing { background: rgba(245, 158, 11, 0.14); color: var(--amber); }
.mg-status-pill.is-failed { background: rgba(244, 63, 94, 0.14); color: var(--rose); }

.mg-backup-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.mg-act-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 13px;
  border-radius: 9px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.2s ease;
}

.mg-act-btn.is-download {
  background: rgba(56, 189, 248, 0.12);
  border-color: rgba(56, 189, 248, 0.28);
  color: var(--cyan);
}
.mg-act-btn.is-download:hover:not(:disabled) { background: var(--cyan); color: #031524; }

.mg-act-btn.is-restore {
  background: rgba(245, 158, 11, 0.12);
  border-color: rgba(245, 158, 11, 0.28);
  color: var(--amber);
}
.mg-act-btn.is-restore:hover:not(:disabled) { background: var(--amber); color: #1f1302; }

.mg-act-btn.is-delete {
  background: rgba(244, 63, 94, 0.12);
  border-color: rgba(244, 63, 94, 0.28);
  color: var(--rose);
}
.mg-act-btn.is-delete:hover { background: #f43f5e; color: #ffffff; }

.mg-act-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

/* Empty State */
.mg-empty-state {
  padding: 64px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.mg-empty-icon {
  width: 56px;
  height: 56px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid var(--border-subtle);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 4px;
}

.mg-empty-state h3 {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
  margin: 0;
}

.mg-empty-state p {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 0 0 8px;
}

/* Modal */
.mg-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  background: rgba(2, 4, 8, 0.82);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.mg-modal-card {
  width: 100%;
  max-width: 780px;
  background: var(--bg-surface);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 18px;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.72);
  overflow: hidden;
}

.mg-modal-head {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.mg-modal-head h3 {
  font-size: 17px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 2px;
}

.mg-modal-head p {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0;
}

.mg-modal-close {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: var(--text-secondary);
  font-size: 20px;
  cursor: pointer;
}

.mg-modal-body {
  padding: 22px;
}

.mg-option-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
}

.mg-option-card {
  text-align: left;
  background: var(--bg-deep);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 18px;
  cursor: pointer;
  color: inherit;
  font-family: inherit;
  transition: all 0.2s ease;
}

.mg-option-card:hover {
  border-color: rgba(255, 255, 255, 0.2);
}

.mg-option-card.is-active {
  border-color: var(--accent);
  background: rgba(0, 229, 153, 0.06);
  box-shadow: 0 0 0 1px var(--accent);
}

.mg-opt-icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
}

.mg-opt-icon.is-emerald { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-opt-icon.is-cyan { background: rgba(56, 189, 248, 0.14); color: var(--cyan); }
.mg-opt-icon.is-amber { background: rgba(245, 158, 11, 0.14); color: var(--amber); }

.mg-option-card h4 {
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 6px;
}

.mg-option-card p {
  font-size: 12.5px;
  color: var(--text-secondary);
  margin: 0 0 12px;
  line-height: 1.5;
}

.mg-opt-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 5px;
  font-size: 12px;
  color: #cbd5e1;
}

.mg-modal-foot {
  padding: 15px 22px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  background: rgba(0, 0, 0, 0.22);
}

/* Toasts */
.mg-toast-stack {
  position: fixed;
  top: 22px;
  right: 22px;
  z-index: 3000;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mg-toast {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-width: 260px;
  max-width: 400px;
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 600;
  background: #0c1018;
  border: 1px solid var(--border-strong);
  color: #ffffff;
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5);
  cursor: pointer;
}

.mg-toast.is-success { border-color: rgba(0, 229, 153, 0.45); color: var(--accent); }
.mg-toast.is-error { border-color: rgba(244, 63, 94, 0.45); color: #fda4af; }
.mg-toast.is-warning { border-color: rgba(245, 158, 11, 0.45); color: var(--amber); }

.mg-toast-x {
  background: transparent;
  border: none;
  color: inherit;
  font-size: 18px;
  cursor: pointer;
}

@media (max-width: 768px) {
  .mg-bk-page {
    padding: 18px 16px 88px;
  }

  .mg-option-grid {
    grid-template-columns: 1fr;
  }
}
</style>
<!-- Legacy styles below removed -->
<style scoped>
.backup-screen {
  background: linear-gradient(135deg, #0f0f23, #1a1a2e, #16213e);
  background-attachment: fixed;
  color: white;
  min-height: 100vh;
  padding: 20px;
  width: 100%;
  max-width: 100vw;
  overflow-x: hidden;
  box-sizing: border-box;
  position: relative;
}

.backup-screen::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: 
    radial-gradient(circle at 20% 80%, rgba(0, 255, 128, 0.06) 0%, transparent 50%),
    radial-gradient(circle at 80% 20%, rgba(0, 255, 128, 0.04) 0%, transparent 50%),
    radial-gradient(circle at 40% 40%, rgba(0, 255, 128, 0.02) 0%, transparent 50%);
  pointer-events: none;
  z-index: 0;
}

.backup-header {
  background: linear-gradient(145deg, rgba(0, 255, 128, 0.05), rgba(0, 255, 128, 0.02));
  border: 1px solid rgba(0, 255, 128, 0.1);
  border-radius: 20px;
  padding: 24px 32px;
  margin-bottom: 32px;
  backdrop-filter: blur(10px);
  position: relative;
  z-index: 1;
  box-shadow: 0 8px 32px rgba(0, 255, 128, 0.1);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.header-left {
  flex: 1;
  min-width: 300px;
}

.page-title {
  font-size: 28px;
  font-weight: 800;
  color: #00ff80;
  margin: 0 0 8px 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

.page-title i {
  font-size: 24px;
}

.page-subtitle {
  font-size: 16px;
  color: #b0b0b0;
  margin: 0;
  line-height: 1.4;
}

.header-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.btn-create-backup {
  background: linear-gradient(135deg, #00ff80, #00cc66);
  color: #0d0d1a;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 16px rgba(0, 255, 128, 0.3);
}

.btn-create-backup:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 255, 128, 0.4);
}

.btn-create-backup:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.backup-status-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 32px;
  position: relative;
  z-index: 1;
}

.status-card {
  background: linear-gradient(145deg, rgba(16, 16, 34, 0.8), rgba(13, 13, 26, 0.9));
  border: 1px solid rgba(0, 255, 128, 0.2);
  border-radius: 16px;
  padding: 24px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.status-card:hover {
  border-color: #00ff80;
  transform: translateY(-4px);
  box-shadow: 0 12px 32px rgba(0, 255, 128, 0.2);
}

.status-icon {
  font-size: 32px;
  color: #00ff80;
  width: 60px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 255, 128, 0.1);
  border-radius: 12px;
}

.status-info h3 {
  font-size: 16px;
  font-weight: 600;
  color: white;
  margin: 0 0 8px 0;
}

.status-count {
  font-size: 24px;
  font-weight: 700;
  color: #00ff80;
  margin: 0 0 4px 0;
}

.status-label {
  font-size: 12px;
  color: #b0b0b0;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.section-title {
  font-size: 24px;
  font-weight: 700;
  color: white;
  margin: 0 0 20px 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

.recent-backups {
  margin-bottom: 32px;
  position: relative;
  z-index: 1;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  flex-wrap: wrap;
  gap: 16px;
}

.btn-refresh {
  background: rgba(0, 255, 128, 0.1);
  color: #00ff80;
  border: 1px solid rgba(0, 255, 128, 0.3);
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-refresh:hover:not(:disabled) {
  background: rgba(0, 255, 128, 0.2);
  border-color: #00ff80;
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.backups-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.backup-item {
  background: linear-gradient(145deg, rgba(16, 16, 34, 0.8), rgba(13, 13, 26, 0.9));
  border: 1px solid rgba(0, 255, 128, 0.2);
  border-radius: 12px;
  padding: 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.backup-item:hover {
  border-color: #00ff80;
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 255, 128, 0.1);
}

.backup-info {
  display: flex;
  align-items: center;
  gap: 16px;
  flex: 1;
}

.backup-icon {
  font-size: 24px;
  color: #00ff80;
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 255, 128, 0.1);
  border-radius: 8px;
}

.backup-details h4 {
  font-size: 16px;
  font-weight: 600;
  color: white;
  margin: 0 0 4px 0;
}

.backup-details p {
  font-size: 14px;
  color: #b0b0b0;
  margin: 0 0 8px 0;
}

.backup-meta {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
}

.backup-size, .backup-date {
  font-size: 12px;
  color: #b0b0b0;
}

.backup-status {
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 4px;
  font-weight: 600;
  text-transform: uppercase;
}

.backup-status.completed {
  background: rgba(0, 255, 128, 0.2);
  color: #00ff80;
}

.backup-status.in_progress {
  background: rgba(255, 193, 7, 0.2);
  color: #ffc107;
}

.backup-status.failed {
  background: rgba(220, 53, 69, 0.2);
  color: #dc3545;
}

.backup-actions {
  display: flex;
  gap: 8px;
}

.btn-action {
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
}

.btn-action.download {
  background: rgba(0, 123, 255, 0.2);
  color: #007bff;
}

.btn-action.download:hover:not(:disabled) {
  background: rgba(0, 123, 255, 0.3);
}

.btn-action.restore {
  background: rgba(40, 167, 69, 0.2);
  color: #28a745;
}

.btn-action.restore:hover:not(:disabled) {
  background: rgba(40, 167, 69, 0.3);
}

.btn-action.delete {
  background: rgba(220, 53, 69, 0.2);
  color: #dc3545;
}

.btn-action.delete:hover {
  background: rgba(220, 53, 69, 0.3);
}

.btn-action:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  background: linear-gradient(145deg, rgba(16, 16, 34, 0.8), rgba(13, 13, 26, 0.9));
  border: 1px solid rgba(0, 255, 128, 0.2);
  border-radius: 16px;
  backdrop-filter: blur(10px);
}

.empty-icon {
  font-size: 64px;
  color: #00ff80;
  margin-bottom: 20px;
}

.empty-state h3 {
  font-size: 24px;
  font-weight: 600;
  color: white;
  margin: 0 0 12px 0;
}

.empty-state p {
  font-size: 16px;
  color: #b0b0b0;
  margin: 0 0 24px 0;
}


/* Backup Modal Styles */
.backup-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

.backup-modal {
  background: linear-gradient(145deg, rgba(16, 16, 34, 0.95), rgba(13, 13, 26, 0.98));
  border: 1px solid rgba(0, 255, 128, 0.3);
  border-radius: 20px;
  max-width: 800px;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
  backdrop-filter: blur(20px);
  box-shadow: 0 20px 60px rgba(0, 255, 128, 0.2);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24px 32px;
  border-bottom: 1px solid rgba(0, 255, 128, 0.2);
}

.modal-header h3 {
  font-size: 24px;
  font-weight: 700;
  color: #00ff80;
  margin: 0;
}

.close-btn {
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #b0b0b0;
  font-size: 18px;
  cursor: pointer;
  padding: 8px;
  border-radius: 50%;
  transition: all 0.3s ease;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  z-index: 10;
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  color: white;
  border-color: rgba(255, 255, 255, 0.3);
  transform: scale(1.1);
}

.close-btn:active {
  transform: scale(0.95);
}

.modal-body {
  padding: 32px;
}

.modal-description {
  font-size: 16px;
  color: #b0b0b0;
  margin: 0 0 24px 0;
  text-align: center;
}

.backup-options-modal {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 24px;
}

.option-card-modal {
  background: linear-gradient(145deg, rgba(16, 16, 34, 0.8), rgba(13, 13, 26, 0.9));
  border: 1px solid rgba(0, 255, 128, 0.2);
  border-radius: 16px;
  padding: 24px;
  cursor: pointer;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
  position: relative;
  overflow: hidden;
}

.option-card-modal:hover {
  border-color: #00ff80;
  transform: translateY(-4px);
  box-shadow: 0 12px 32px rgba(0, 255, 128, 0.2);
}

.option-card-modal.active {
  border-color: #00ff80;
  background: linear-gradient(145deg, rgba(0, 255, 128, 0.1), rgba(0, 255, 128, 0.05));
  box-shadow: 0 8px 24px rgba(0, 255, 128, 0.3);
}

.option-card-modal .option-icon {
  font-size: 32px;
  color: #00ff80;
  margin-bottom: 16px;
  width: 60px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 255, 128, 0.1);
  border-radius: 12px;
}

.option-card-modal h4 {
  font-size: 18px;
  font-weight: 600;
  color: white;
  margin: 0 0 8px 0;
}

.option-card-modal p {
  font-size: 14px;
  color: #b0b0b0;
  margin: 0 0 16px 0;
  line-height: 1.4;
}

.option-card-modal .option-features {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.option-card-modal .feature {
  font-size: 12px;
  color: #00ff80;
  display: flex;
  align-items: center;
  gap: 6px;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 16px;
  padding: 24px 32px;
  border-top: 1px solid rgba(0, 255, 128, 0.2);
}

.btn-cancel {
  background: rgba(255, 255, 255, 0.1);
  color: #b0b0b0;
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 8px;
  padding: 12px 24px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-cancel:hover {
  background: rgba(255, 255, 255, 0.2);
  color: white;
  border-color: rgba(255, 255, 255, 0.3);
}

.btn-confirm {
  background: linear-gradient(135deg, #00ff80, #00cc66);
  color: #0d0d1a;
  border: none;
  border-radius: 8px;
  padding: 12px 24px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 16px rgba(0, 255, 128, 0.3);
}

.btn-confirm:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 255, 128, 0.4);
}

.btn-confirm:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

/* Mobile Modal Styles */
@media (max-width: 768px) {
  .backup-modal-overlay {
    padding: 10px;
  }
  
  .backup-modal {
    max-height: 95vh;
  }
  
  .modal-header {
    padding: 20px;
  }
  
  .modal-header h3 {
    font-size: 20px;
  }
  
  .close-btn {
    width: 32px;
    height: 32px;
    font-size: 16px;
  }
  
  .modal-body {
    padding: 20px;
  }
  
  .backup-options-modal {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  
  .option-card-modal {
    padding: 20px;
  }
  
  .modal-footer {
    padding: 20px;
    flex-direction: column;
  }
  
  .btn-cancel,
  .btn-confirm {
    width: 100%;
    justify-content: center;
  }
}

/* Toast Notifications */
.toast-container {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 2000;
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-width: 400px;
}

.toast {
  background: linear-gradient(145deg, rgba(16, 16, 34, 0.95), rgba(13, 13, 26, 0.98));
  border: 1px solid rgba(0, 255, 128, 0.3);
  border-radius: 12px;
  padding: 16px 20px;
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  backdrop-filter: blur(20px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
  animation: slideInRight 0.3s ease;
  position: relative;
  overflow: hidden;
}

.toast:hover {
  transform: translateX(-4px);
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
}

.toast-success {
  border-color: #00ff80;
  background: linear-gradient(145deg, rgba(0, 255, 128, 0.1), rgba(16, 16, 34, 0.95));
}

.toast-error {
  border-color: #ff4757;
  background: linear-gradient(145deg, rgba(255, 71, 87, 0.1), rgba(16, 16, 34, 0.95));
}

.toast-warning {
  border-color: #ffa502;
  background: linear-gradient(145deg, rgba(255, 165, 2, 0.1), rgba(16, 16, 34, 0.95));
}

.toast-info {
  border-color: #3742fa;
  background: linear-gradient(145deg, rgba(55, 66, 250, 0.1), rgba(16, 16, 34, 0.95));
}

.toast-icon {
  font-size: 20px;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.toast-success .toast-icon {
  color: #00ff80;
}

.toast-error .toast-icon {
  color: #ff4757;
}

.toast-warning .toast-icon {
  color: #ffa502;
}

.toast-info .toast-icon {
  color: #3742fa;
}

.toast-content {
  flex: 1;
  min-width: 0;
}

.toast-message {
  color: white;
  font-size: 14px;
  font-weight: 500;
  margin: 0;
  line-height: 1.4;
  word-wrap: break-word;
}

.toast-close {
  background: none;
  border: none;
  color: #b0b0b0;
  font-size: 14px;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  transition: all 0.2s ease;
  flex-shrink: 0;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.toast-close:hover {
  background: rgba(255, 255, 255, 0.1);
  color: white;
}

@keyframes slideInRight {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

@keyframes slideOutRight {
  from {
    transform: translateX(0);
    opacity: 1;
  }
  to {
    transform: translateX(100%);
    opacity: 0;
  }
}

.toast.removing {
  animation: slideOutRight 0.3s ease forwards;
}

/* Mobile Toast Styles */
@media (max-width: 768px) {
  .toast-container {
    top: 10px;
    right: 10px;
    left: 10px;
    max-width: none;
  }
  
  .toast {
    padding: 14px 16px;
  }
  
  .toast-message {
    font-size: 13px;
  }
  
  .toast-icon {
    font-size: 18px;
    width: 20px;
    height: 20px;
  }
  
  .toast-close {
    font-size: 12px;
    width: 20px;
    height: 20px;
  }
}

/* Responsive Design */
@media (max-width: 768px) {
  .backup-screen {
    padding: 16px;
  }
  
  .backup-header {
    padding: 20px;
    margin-bottom: 24px;
  }
  
  .header-content {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .page-title {
    font-size: 24px;
  }
  
  .backup-status-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  
  
  .backup-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }
  
  .backup-actions {
    width: 100%;
    justify-content: flex-end;
  }
  
}

@media (max-width: 480px) {
  .backup-screen {
    padding: 12px;
  }
  
  .backup-header {
    padding: 16px;
  }
  
  .page-title {
    font-size: 20px;
  }
  
  .status-card {
    padding: 16px;
  }
  
  .option-card {
    padding: 16px;
  }
  
  .backup-item {
    padding: 16px;
  }
  
  .backup-meta {
    flex-direction: column;
    gap: 4px;
  }
}
</style>
