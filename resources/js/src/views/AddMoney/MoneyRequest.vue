<template>
  <div class="money-request-screen mg-obsidian-screen" :class="{ 'gt-user-mobile-page': !isAdmin }">
    <!-- Header Section -->
    <div class="mg-page-head">
      <div>
        <div class="mg-eyebrow">{{ isAdmin ? 'ADMIN • WALLET LEDGER' : 'TRADER WALLET' }}</div>
        <h1 class="mg-title">Fund Requests</h1>
        <p class="mg-subtitle">Review, verify, and manage all wallet deposit requests</p>
      </div>
      <div class="mg-head-actions">
        <button
          v-if="!isAdmin"
          class="mg-btn-primary"
          :disabled="loading"
          @click="openRequestModal()"
        >
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
          <span>Add Fund</span>
        </button>

        <button class="mg-btn-refresh" @click="fetchRequestss" :disabled="modalLoading">
          <svg :class="{ 'is-spinning': modalLoading }" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          <span>{{ modalLoading ? 'Refreshing...' : 'Refresh' }}</span>
        </button>

        <button class="mg-btn-refresh" @click="updateStats">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
          <span>Sync Stats</span>
        </button>
      </div>
    </div>

    <!-- Success Message -->
    <div v-if="successMessage" class="mg-success-banner">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ successMessage }}</span>
    </div>

    <!-- KPI Stats Cards -->
    <div class="mg-kpi-grid">
      <div v-if="!isAdmin" class="mg-kpi-card is-accent">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Available Balance</span>
          <button @click="fetchUserBalance" class="mg-mini-refresh" :disabled="balanceLoading" title="Refresh balance">
            <svg :class="{ 'is-spinning': balanceLoading }" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          </button>
        </div>
        <div class="mg-kpi-val is-emerald">₹{{ formatBalance(userBalance) }}</div>
        <div class="mg-kpi-hint">Live wallet balance</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Total Requests</span>
          <span class="mg-kpi-icon is-cyan">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ totalRequests || 0 }}</div>
        <div class="mg-kpi-hint">All deposit submissions</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Pending</span>
          <span class="mg-kpi-icon is-amber">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-amber-txt">{{ pendingRequests || 0 }}</div>
        <div class="mg-kpi-hint">Awaiting verification</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Approved</span>
          <span class="mg-kpi-icon is-emerald-bg">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-emerald">{{ approvedRequests || 0 }}</div>
        <div class="mg-kpi-hint">Credited to wallets</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Rejected</span>
          <span class="mg-kpi-icon is-rose-bg">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-rose">{{ rejectedRequests || 0 }}</div>
        <div class="mg-kpi-hint">Declined transactions</div>
      </div>
    </div>

    <!-- Requests Table Container -->
    <div class="mg-table-shell">
      <!-- Mobile Navigation Component - Only for Admin Users -->
      <AdminMobileNav v-if="isAdmin" />

      <div class="mg-table-head">
        <div>
          <h3>Deposit Ledger</h3>
          <span class="mg-table-count">{{ totalRequests || 0 }} total records</span>
        </div>
      </div>

      <div v-if="modalLoading" class="mg-state-box">
        <div class="mg-spinner"></div>
        <p>Loading fund requests...</p>
      </div>

      <div v-else-if="!fetchRequests || fetchRequests.length === 0" class="mg-state-box">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
        <h4>No Fund Requests Found</h4>
        <p>New wallet deposit requests will appear here automatically.</p>
      </div>

      <div v-else-if="isAdmin" class="mg-table-wrap">
        <b-table
          :items="fetchRequests"
          :fields="tableFields"
          :busy="modalLoading"
          responsive
          class="mg-b-table"
        >
          <template #cell(amount)="data">
            <span class="mg-amount-cell">₹{{ Number(data.item.amount).toLocaleString('en-IN') }}</span>
          </template>

          <template #cell(status)="data">
            <span class="mg-status-pill" :class="'is-' + data.item.status">
              <span class="mg-status-dot"></span>
              {{ data.item.status }}
            </span>
            <div
              v-if="data.item.status === 'rejected' && data.item.reject_reason"
              class="mg-reject-reason"
            >
              Reason: {{ data.item.reject_reason }}
            </div>
          </template>

          <template #cell(image_path)="data">
            <button
              type="button"
              @click="showImage(data.item.image_path)"
              class="mg-receipt-btn"
            >
              View Receipt
            </button>
          </template>

          <template #cell(actions)="data">
            <div v-if="data.item.status === 'pending' && isAdmin" class="mg-row-actions">
              <button type="button" class="mg-act-approve" @click="approveRequest(data.item)">
                Approve
              </button>
              <button type="button" class="mg-act-reject" @click="rejectRequest(data.item)">
                Reject
              </button>
            </div>
            <div
              v-else-if="!isAdmin && data.item.request_by === currentUserId && data.item.status === 'pending'"
              class="mg-row-actions"
            >
              <button type="button" class="mg-act-edit" @click="openRequestModal(data.item.id)">
                Edit
              </button>
              <button type="button" class="mg-act-reject" @click="deleteRequest(data.item.id)">
                Delete
              </button>
            </div>
            <span v-else class="mg-no-act">—</span>
          </template>
        </b-table>
      </div>

      <!-- User Mobile App Ledger: card list instead of desktop table -->
      <div v-else class="gt-m-list">
        <div
          v-for="item in fetchRequests"
          :key="item.id"
          class="gt-m-card"
          :class="'is-' + item.status"
        >
          <div class="gt-m-card-top">
            <div class="gt-m-main">
              <span class="gt-m-amount">₹{{ Number(item.amount).toLocaleString('en-IN') }}</span>
              <span class="gt-m-date">
                <i class="fas fa-clock"></i> {{ formatDateLabel(item.created_at) }}
              </span>
            </div>
            <span class="mg-status-pill" :class="'is-' + item.status">
              <span class="mg-status-dot"></span>
              {{ item.status }}
            </span>
          </div>

          <div v-if="item.status === 'rejected' && item.reject_reason" class="gt-m-reason">
            <i class="fas fa-circle-exclamation"></i> {{ item.reject_reason }}
          </div>

          <div class="gt-m-actions">
            <button type="button" class="gt-m-btn is-ghost" @click="showImage(item.image_path)">
              <i class="fas fa-receipt"></i> Receipt
            </button>
            <template v-if="item.status === 'pending' && item.request_by === currentUserId">
              <button type="button" class="gt-m-btn is-blue" @click="openRequestModal(item.id)">
                <i class="fas fa-pen"></i> Edit
              </button>
              <button type="button" class="gt-m-btn is-red" @click="deleteRequest(item.id)">
                <i class="fas fa-trash"></i> Delete
              </button>
            </template>
          </div>
        </div>
      </div>

        <div
          v-if="modalLoading"
          class="d-flex justify-content-center align-items-center"
          style="height: 100px"
        >
          <i class="fas fa-spinner fa-spin fa-3x"></i>
        </div>

        <div v-if="isAdmin" class="mx-2 mb-2">
          <b-row class="align-items-center">
            <b-col cols="12" md="4">
              <div class="d-flex align-items-center" v-if="!modalLoading">
                <span class="mr-2 showing_pagination_result">Show</span>
                <v-select
                  v-model="perPage"
                  :options="perPageOptions"
                  :clearable="false"
                  class="mr-2"
                />
                <span class="showing_pagination_result">entries</span>
              </div>
            </b-col>
            <b-col cols="12" md="4" v-if="!modalLoading">
              <div class="d-flex align-items-center">
                <span class="showing_pagination_result"
                  >Showing {{ rangeStart }} to {{ rangeEnd }} of
                  {{ totalrows }} entries</span
                >
              </div>
            </b-col>
            <b-col cols="12" md="4">
              <div class="d-flex justify-content-end">
                <b-pagination
                  v-if="totalrows > 0 && !modalLoading"
                  v-model="currentPage"
                  :total-rows="totalrows"
                  :per-page="perPage"
                  @input="fetchEntries"
                  pills
                  first-number
                  last-number
                  prev-class="prev-item"
                  next-class="next-item"
                >
                  <template #prev-text>
                    <i class="fa-solid fa-angles-left"></i>
                  </template>
                  <template #next-text>
                    <i class="fa-solid fa-angles-right"></i>
                  </template>
                </b-pagination>
              </div>
            </b-col>
          </b-row>
        </div>

        <!-- User Mobile App Pagination (10 per page, Prev / Next) -->
        <div v-else-if="!modalLoading && totalrows > 0" class="gt-m-pager">
          <button
            type="button"
            class="gt-m-page-btn"
            :disabled="currentPage <= 1"
            @click="currentPage > 1 && (currentPage = currentPage - 1)"
          >
            <i class="fas fa-chevron-left"></i> Prev
          </button>
          <div class="gt-m-page-info">
            <span class="gt-m-page-num">Page {{ currentPage }} / {{ Math.max(1, Math.ceil(totalrows / perPage)) }}</span>
            <span class="gt-m-page-sub">{{ rangeStart }}–{{ rangeEnd }} of {{ totalrows }}</span>
          </div>
          <button
            type="button"
            class="gt-m-page-btn is-next"
            :disabled="currentPage >= Math.ceil(totalrows / perPage)"
            @click="currentPage < Math.ceil(totalrows / perPage) && (currentPage = currentPage + 1)"
          >
            Next <i class="fas fa-chevron-right"></i>
          </button>
        </div>
      </div>
      <!-- Professional Money Request Modal -->
      <b-modal
        v-model="showRequestModal"
        @hide="resetModal"
        centered
        size="xl"
        hide-footer
        modal-class="modern-modal wide-modal"
        header-class="modern-modal-header"
        body-class="modern-modal-body"
      >
        <template #header>
          <div class="modal-header-content">
            <div class="modal-icon">
              <i class="fas fa-credit-card"></i>
            </div>
            <div class="modal-title-section">
              <h4 class="modal-title">{{ isEdit ? 'Edit Money Request' : 'Create Money Request' }}</h4>
              <p class="modal-subtitle">{{ isEdit ? 'Update your money request details' : 'Add funds to your account' }}</p>
            </div>
            <button type="button" class="modal-close-btn" @click="showRequestModal = false">
              <i class="fas fa-times"></i>
            </button>
          </div>
        </template>

        <!-- Loading State -->
        <div v-if="editmodalLoading && isEdit" class="loading-container">
          <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
          </div>
          <p class="loading-text">Loading request details...</p>
        </div>

        <!-- Admin Payment Details Section -->
        <div v-if="!editmodalLoading && primaryPaymentDetails" class="admin-payment-section">
          <div class="section-header">
            <div class="section-icon">
              <i class="fas fa-credit-card"></i>
            </div>
                      <div class="section-title">
            <h4>💳 Payment Details</h4>
          </div>
          </div>
          
          <div class="payment-details-grid">
            <div v-if="primaryPaymentDetails.bank_name" class="detail-item locked">
              <label class="detail-label">
                <i class="fas fa-university"></i>
                Bank Name
              </label>
              <span 
                class="detail-value clickable-value" 
                @click="copyToClipboard(primaryPaymentDetails.bank_name, 'Bank Name')"
                :title="`Click to copy ${primaryPaymentDetails.bank_name}`"
              >
                {{ primaryPaymentDetails.bank_name }}
                <i class="fas fa-copy copy-icon"></i>
              </span>
              <i class="fas fa-lock detail-lock"></i>
            </div>
            
            <div v-if="upiPayeeName" class="detail-item locked">
              <label class="detail-label">
                <i class="fas fa-user"></i>
                Account Holder
              </label>
              <span 
                class="detail-value clickable-value" 
                @click="copyToClipboard(upiPayeeName, 'Account Holder')"
                :title="`Click to copy ${upiPayeeName}`"
              >
                {{ upiPayeeName }}
                <i class="fas fa-copy copy-icon"></i>
              </span>
              <i class="fas fa-lock detail-lock"></i>
            </div>
            
            <div v-if="primaryPaymentDetails.account_number" class="detail-item locked">
              <label class="detail-label">
                <i class="fas fa-hashtag"></i>
                Account Number
              </label>
              <span 
                class="detail-value clickable-value" 
                @click="copyToClipboard(primaryPaymentDetails.account_number, 'Account Number')"
                :title="`Click to copy ${primaryPaymentDetails.account_number}`"
              >
                {{ primaryPaymentDetails.account_number }}
                <i class="fas fa-copy copy-icon"></i>
              </span>
              <i class="fas fa-lock detail-lock"></i>
            </div>
            
            <div v-if="primaryPaymentDetails.ifsc_code" class="detail-item locked">
              <label class="detail-label">
                <i class="fas fa-angle-double-right"></i>
                IFSC Code
              </label>
              <span 
                class="detail-value clickable-value" 
                @click="copyToClipboard(primaryPaymentDetails.ifsc_code, 'IFSC Code')"
                :title="`Click to copy ${primaryPaymentDetails.ifsc_code}`"
              >
                {{ primaryPaymentDetails.ifsc_code }}
                <i class="fas fa-copy copy-icon"></i>
              </span>
              <i class="fas fa-lock detail-lock"></i>
            </div>
            
            <div v-if="primaryPaymentDetails.qr_code" class="detail-item locked">
              <label class="detail-label">
                <i class="fas fa-qrcode"></i>
                UPI ID
              </label>
              <span 
                class="detail-value clickable-value" 
                @click="copyToClipboard(primaryPaymentDetails.qr_code, 'UPI ID')"
                :title="`Click to copy ${primaryPaymentDetails.qr_code}`"
              >
                {{ primaryPaymentDetails.qr_code }}
                <i class="fas fa-copy copy-icon"></i>
              </span>
              <i class="fas fa-lock detail-lock"></i>
            </div>
            
            <div v-if="primaryPaymentDetails.barcode_image" class="detail-item locked barcode-item">
              <label class="detail-label">
                <i class="fas fa-barcode"></i>
                Barcode
              </label>
              <div class="barcode-preview">
                <img 
                  :src="`/storage/${primaryPaymentDetails.barcode_image}`" 
                  :alt="'Payment Barcode'"
                  class="barcode-thumbnail"
                />
                <button 
                  @click="openBarcodeModal" 
                  class="view-barcode-btn"
                  type="button"
                >
                  <i class="fas fa-eye"></i>
                  View
                </button>
              </div>
              <i class="fas fa-lock detail-lock"></i>
            </div>
          </div>
        </div>

        <!-- Money Request Form -->
        <div v-if="!editmodalLoading" class="money-form-container">
          <form @submit.prevent="submitRequest" class="money-form">
            <!-- Amount Input -->
            <div class="form-group-modern">
              <label class="form-label-modern">
                <i class="fas fa-rupee-sign"></i>
                Amount (₹)
              </label>
              <div class="input-wrapper">
                <input
                  type="number"
                  v-model="requestData.amount"
                  required
                  min="1"
                  placeholder="Enter amount"
                  class="form-input-modern"
                  :class="{ 'error': hasErrors('amount') }"
                  @input="removeError('amount')"
                />
                <div class="input-icon">
                  <i class="fas fa-rupee-sign"></i>
                </div>
              </div>
              <div class="input-help">
                Enter the exact amount you paid
              </div>
              <div class="gt-quick-amounts">
                <button
                  v-for="preset in [10000, 20000, 50000, 80000]"
                  :key="preset"
                  type="button"
                  class="gt-amt-chip"
                  :class="{ active: Number(requestData.amount) === preset }"
                  @click="requestData.amount = preset; removeError('amount')"
                >
                  ₹{{ preset.toLocaleString('en-IN') }}
                </button>
              </div>
              <div v-if="hasErrors('amount')" class="error-text">
                <i class="fas fa-exclamation-circle"></i>
                {{ getErrors("amount") }}
              </div>
            </div>

            <!-- Open PhonePe / GPay / Paytm with UPI deep link -->
            <div v-if="upiVpa" class="upi-pay-launch">
              <div class="upi-pay-launch__copy">
                <strong>Pay with UPI app</strong>
                <span class="upi-pay-launch__desc">
                  Open PhonePe / GPay / Paytm directly — no QR screenshot needed.
                </span>
              </div>
              <button
                type="button"
                class="upi-pay-main-btn"
                @click="openUpiApp('upi')"
              >
                <i class="fas fa-mobile-alt" aria-hidden="true"></i>
                <span class="upi-pay-main-btn__label">
                  <span class="upi-pay-main-btn__title">Open UPI App</span>
                  <span v-if="upiAmountLabel" class="upi-pay-main-btn__amt">Pay ₹{{ upiAmountLabel }}</span>
                </span>
              </button>
              <div class="upi-app-row">
                <button type="button" class="upi-app-chip is-phonepe" @click="openUpiApp('phonepe')">
                  PhonePe
                </button>
                <button type="button" class="upi-app-chip is-gpay" @click="openUpiApp('gpay')">
                  GPay
                </button>
                <button type="button" class="upi-app-chip is-paytm" @click="openUpiApp('paytm')">
                  Paytm
                </button>
              </div>
              <p v-if="!upiAmountReady" class="upi-pay-hint">
                Enter amount first so it auto-fills in the UPI app.
              </p>
            </div>

            <!-- Payment Receipt Upload -->
            <div class="form-group-modern">
              <label class="form-label-modern">
                <i class="fas fa-receipt"></i>
                Payment Receipt
              </label>
              <div class="file-upload-wrapper">
                <!-- Full-area overlay input: zero-size + label fails on many mobile browsers -->
                <input
                  ref="receiptInput"
                  type="file"
                  accept="image/*,.jpg,.jpeg,.png,.gif,.webp"
                  :required="!isEdit"
                  class="file-input-overlay"
                  @change="handleFileChange"
                  @click.stop
                />
                <div
                  class="file-upload-area"
                  role="button"
                  tabindex="0"
                  @click.prevent="openReceiptPicker"
                  @keydown.enter.prevent="openReceiptPicker"
                  @keydown.space.prevent="openReceiptPicker"
                >
                  <div class="file-upload-content">
                    <div class="file-upload-icon">
                      <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="file-upload-text">
                      <span class="upload-title">{{ requestData.image ? 'Change receipt photo' : 'Tap to upload receipt' }}</span>
                      <span class="upload-subtitle">Gallery / Files · Max 2MB (JPEG, PNG, GIF)</span>
                    </div>
                    <button type="button" class="file-browse-btn" @click.stop.prevent="openReceiptPicker">
                      <i class="fas fa-folder-open"></i>
                      Choose photo
                    </button>
                  </div>
                  <div v-if="requestData.image" class="file-selected">
                    <i class="fas fa-check-circle"></i>
                    {{ requestData.image.name || 'File selected' }}
                  </div>
                </div>
              </div>
              <div v-if="isEdit && requestData.image_path" class="current-receipt">
                <button type="button" @click="showImage(requestData.image_path)" class="view-receipt-btn">
                  <i class="fas fa-eye"></i>
                  View Current Receipt
                </button>
              </div>
              <div class="input-help">
                Upload a clear image of your payment receipt or screenshot
              </div>
              <div v-if="hasErrors('image')" class="error-text">
                <i class="fas fa-exclamation-circle"></i>
                {{ getErrors("image") }}
              </div>
            </div>



            <!-- Form Actions -->
            <div class="form-actions">
              <button type="button" class="btn-cancel" @click="closeModal">
                <i class="fas fa-times"></i>
                Cancel
              </button>
              <button type="submit" class="btn-submit" :disabled="loading">
                <span v-if="loading" class="btn-loading">
                  <i class="fas fa-spinner fa-spin"></i>
                  Processing...
                </span>
                <span v-else class="btn-content">
                  <i class="fas fa-paper-plane"></i>
                  {{ isEdit ? "Update Request" : "Submit Request" }}
                </span>
              </button>
            </div>
          </form>
        </div>
      </b-modal>

      <!-- Image Preview Modal -->
      <!-- Obsidian Payment Receipt Popup -->
      <div v-if="showImageModal" class="mg-modal-overlay" @click.self="showImageModal = false">
        <div class="mg-modal-card mg-receipt-modal">
          <div class="mg-modal-head">
            <div class="mg-modal-title-wrap">
              <span class="mg-modal-badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
              </span>
              <div>
                <h3>Payment Receipt</h3>
                <p>Verify transaction proof before approval</p>
              </div>
            </div>
            <button type="button" class="mg-modal-close" @click="showImageModal = false">&times;</button>
          </div>

          <div class="mg-receipt-stage">
            <img
              v-if="imagePreviewUrl && !imagePreviewFailed"
              :src="imagePreviewUrl"
              alt="Payment Receipt"
              class="mg-receipt-img"
              @error="imagePreviewFailed = true"
            />
            <div v-if="!imagePreviewUrl || imagePreviewFailed" class="mg-receipt-fallback">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
              <span>{{ imagePreviewFailed ? 'Receipt file missing on server' : 'Receipt preview' }}</span>
            </div>
          </div>

          <div class="mg-modal-foot">
            <button type="button" class="mg-btn-ghost-modal" @click="showImageModal = false">Close</button>
            <button type="button" class="mg-btn-primary" @click="downloadImage">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              <span>Download Receipt</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Barcode Preview Modal -->
      <b-modal 
        v-model="showBarcodeModal" 
        title="Payment Barcode" 
        centered 
        size="lg"
        modal-class="barcode-modal"
      >
        <div class="text-center">
          <img 
            :src="`/storage/${primaryPaymentDetails?.barcode_image}`" 
            alt="Payment Barcode" 
            class="barcode-modal-image" 
          />
        </div>
        <template #modal-footer>
          <b-button
            v-if="upiVpa"
            variant="success"
            @click="openUpiApp('upi')"
          >
            Open UPI App to Pay
          </b-button>
          <b-button variant="primary" @click="downloadBarcode">Download Barcode</b-button>
        </template>
      </b-modal>

      <!-- Obsidian Reject Reason Popup -->
      <div v-if="showRejectModal" class="mg-modal-overlay" @click.self="showRejectModal = false">
        <div class="mg-modal-card mg-reject-modal">
          <div class="mg-modal-head">
            <div class="mg-modal-title-wrap">
              <span class="mg-modal-badge is-rose">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
              </span>
              <div>
                <h3>Reject Fund Request</h3>
                <p>Provide a clear reason for declining this deposit</p>
              </div>
            </div>
            <button type="button" class="mg-modal-close" @click="showRejectModal = false">&times;</button>
          </div>

          <div class="mg-modal-body">
            <label for="rejectReason" class="mg-modal-label">Rejection Reason</label>
            <textarea
              id="rejectReason"
              v-model="rejectReason"
              rows="3"
              required
              placeholder="e.g., UTR mismatch, unclear receipt, or amount discrepancy..."
              class="mg-modal-textarea"
            ></textarea>
          </div>

          <div class="mg-modal-foot">
            <button type="button" class="mg-btn-ghost-modal" @click="showRejectModal = false">Cancel</button>
            <button type="button" class="mg-btn-danger-modal" @click="confirmReject">Confirm Reject</button>
          </div>
        </div>
      </div>
  </div>
</template>

<script>
import "vue-select/dist/vue-select.css";
import axios from "@axios";
import vSelect from "vue-select";
import AdminMobileNav from '../../components/AdminMobileNav.vue';

// Human-readable date in the user's local timezone, e.g. "10 Dec 2026, 11:37 am"
const formatHumanDate = (value) => {
  if (!value) return '—';
  const d = new Date(value);
  if (isNaN(d.getTime())) return value;
  return d.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
};

export default {
  components: { 
    vSelect,
    AdminMobileNav
  },
  data() {
    return {
      errors: {},

      fetchRequests: [],
      userBalance: 0,
      balanceLoading: false,
      fields: [
        { key: "amount", label: "Amount", sortable: true },
        { key: "status", label: "Status", sortable: true },
        {
          key: "request_by",
          label: "User Name",
          formatter: (value, key, item) => item.requester?.name || 'N/A',
        },
        {
          key: "request_create_for",
          label: "Recipient",
          formatter: (value, key, item) => item.recipient.name,
        },
        {
          key: "created_at",
          label: "Request Date",
          sortable: true,
          formatter: (value) => formatHumanDate(value),
        },
        { key: "image_path", label: "Receipt" },
        { key: "actions", label: "Actions" },
      ],
      requestData: {
        amount: "",
        image: null,
        request_create_for: null,
        image_path: null,
      },
      showRequestModal: false,
      showImageModal: false,
      imagePreviewFailed: false,
      showRejectModal: false,
      isEdit: false,
      loading: false,
      successMessage: "",

      totalrows: 0,
      currentPage: 1,
      perPage: 10,
      perPageOptions: [10, 25, 50, 100],
      sortBy: "",
      sortDesc: true,
      modalLoading: false,
      editmodalLoading: false,
      imagePreviewUrl: "",
      currentEditId: null,
      currentRequestToReject: null,
      rejectReason: "",
      isAdmin: false,
      currentUserId: null,
      primaryPaymentDetails: null,
      primaryPaymentLoading: false,
      showBarcodeModal: false,
      // KPI counters (kept in data so template never warns before fetch)
      totalRequests: 0,
      pendingRequests: 0,
      approvedRequests: 0,
      rejectedRequests: 0,
    };
  },
  computed: {
    rangeStart() {
      if (this.totalrows === 0) return 0;
      return (this.currentPage - 1) * this.perPage + 1;
    },
    rangeEnd() {
      if (this.currentPage * this.perPage >= this.totalrows) {
        return this.totalrows;
      } else {
        return this.currentPage * this.perPage;
      }
    },
    tableFields() {
      return [
        { key: "amount", label: "Amount", sortable: true },
        { key: "status", label: "Status", sortable: true },
        { 
          key: "request_by", 
          label: "User Name", 
          sortable: true,
          formatter: (value, key, item) => item.requester?.name || 'N/A'
        },
        {
          key: "created_at",
          label: "Request Date",
          sortable: true,
          formatter: (value) => formatHumanDate(value)
        },
        { key: "image_path", label: "Receipt" },
        { key: "actions", label: "Actions" }
      ];
    },
    upiVpa() {
      const vpa = this.primaryPaymentDetails?.qr_code;
      return vpa ? String(vpa).trim() : '';
    },
    upiPayeeName() {
      const d = this.primaryPaymentDetails || {};
      return String(d.account_holder_name || d.account_holder || '').trim();
    },
    upiAmountReady() {
      const n = Number(this.requestData?.amount);
      return Number.isFinite(n) && n > 0;
    },
    upiAmountLabel() {
      if (!this.upiAmountReady) return '';
      return Number(this.requestData.amount).toLocaleString('en-IN', {
        maximumFractionDigits: 2,
      });
    },
  },
  mounted() {
    this.fetchUserInfo();
    this.fetchRequestss();
    this.fetchUserBalance();
    this.fetchPrimaryPaymentDetails();
  },
  watch: {
    fetchRequests: {
      immediate: true,
      handler() {
        this.recomputeRequestStats();
      },
    },
    totalrows() {
      this.recomputeRequestStats();
    },
    // Refetch when page changes
    currentPage() {
      this.fetchRequestss();
    },
    // Refetch when per-page changes and reset to first page
    perPage() {
      this.currentPage = 1;
      this.fetchRequestss();
    },
  },
  methods: {
    // Unified handler for pagination component @input
    fetchEntries() {
      this.fetchRequestss();
    },
    fetchUserInfo() {
      // Fetch current user info (you need to implement this API endpoint)
      axios
        .get("/user-info")
        .then((response) => {
          this.isAdmin = response.data.is_admin;
          this.currentUserId = response.data.id;
        })
        .catch((error) => {
          console.error(error);
        });
    },
    
    async fetchUserBalance() {
      this.balanceLoading = true;
      try {
        const userData = JSON.parse(localStorage.getItem("userData"));
        if (userData && userData.id) {
          const res = await axios.post("/total_b", {
            id: userData.id
          });
          
          if (res.data && res.data.total_balance !== undefined) {
            this.userBalance = res.data.total_balance;
            
            // Update localStorage with latest balance
            userData.total_balance = res.data.total_balance;
            localStorage.setItem("userData", JSON.stringify(userData));
          }
        }
      } catch (error) {
        console.error("Error fetching balance:", error);
        // Try to get balance from localStorage as fallback
        const userData = JSON.parse(localStorage.getItem("userData"));
        if (userData && userData.total_balance !== undefined) {
          this.userBalance = userData.total_balance;
        }
      } finally {
        this.balanceLoading = false;
      }
    },

    fetchPrimaryPaymentDetails() {
      this.primaryPaymentLoading = true;
      axios.get('/payment-collector/primary')
        .then(response => {
          if (response.data.success) {
            this.primaryPaymentDetails = response.data.data;
          }
        })
        .catch(error => {
          console.error('Error fetching primary payment details:', error);
        })
        .finally(() => {
          this.primaryPaymentLoading = false;
        });
    },

      openBarcodeModal() {
    console.log('Opening barcode modal...');
    this.showBarcodeModal = true;
    console.log('showBarcodeModal value:', this.showBarcodeModal);
  },

  copyToClipboard(text, fieldName) {
    if (navigator.clipboard && window.isSecureContext) {
      // Use modern clipboard API
      navigator.clipboard.writeText(text).then(() => {
        this.showCopySuccess(fieldName);
      }).catch(err => {
        console.error('Failed to copy: ', err);
        this.fallbackCopyToClipboard(text, fieldName);
      });
    } else {
      // Fallback for older browsers
      this.fallbackCopyToClipboard(text, fieldName);
    }
  },

  fallbackCopyToClipboard(text, fieldName) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.position = 'fixed';
    textArea.style.left = '-999999px';
    textArea.style.top = '-999999px';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
      document.execCommand('copy');
      this.showCopySuccess(fieldName);
    } catch (err) {
      console.error('Fallback copy failed: ', err);
      this.showCopyError(fieldName);
    }
    
    document.body.removeChild(textArea);
  },

  showCopySuccess(fieldName) {
    this.$bvToast.toast(`${fieldName} copied to clipboard!`, {
      title: 'Success',
      variant: 'success',
      solid: true,
      autoHideDelay: 2000,
      appendToast: true
    });
  },

  showCopyError(fieldName) {
    this.$bvToast.toast(`Failed to copy ${fieldName}`, {
      title: 'Error',
      variant: 'danger',
      solid: true,
      autoHideDelay: 3000,
      appendToast: true
    });
  },

    downloadBarcode() {
      if (this.primaryPaymentDetails?.barcode_image) {
        const link = document.createElement('a');
        link.href = `/storage/${this.primaryPaymentDetails.barcode_image}`;
        link.download = 'payment-barcode.png';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
      }
    },

    buildUpiPayUrl(app = 'upi') {
      if (!this.upiVpa) return null;

      const pa = encodeURIComponent(this.upiVpa);
      const pn = encodeURIComponent(this.upiPayeeName || 'Payment');
      const tn = encodeURIComponent('Wallet top-up');
      const amountPart = this.upiAmountReady
        ? `&am=${encodeURIComponent(Number(this.requestData.amount).toFixed(2))}`
        : '';
      const query = `pa=${pa}&pn=${pn}${amountPart}&cu=INR&tn=${tn}`;

      switch (app) {
        case 'phonepe':
          return `phonepe://pay?${query}`;
        case 'gpay':
          return `tez://upi/pay?${query}`;
        case 'paytm':
          return `paytmmp://pay?${query}`;
        default:
          return `upi://pay?${query}`;
      }
    },

    openUpiApp(app = 'upi') {
      if (!this.upiVpa) {
        this.$bvToast.toast('UPI ID not available. Please contact support.', {
          title: 'UPI',
          variant: 'danger',
          solid: true,
          autoHideDelay: 3000,
        });
        return;
      }

      if (!this.upiAmountReady) {
        this.$bvToast.toast('Pehle amount enter karo, phir UPI app open karo.', {
          title: 'Enter amount',
          variant: 'warning',
          solid: true,
          autoHideDelay: 2800,
        });
      }

      const url = this.buildUpiPayUrl(app);
      if (!url) return;

      // Custom scheme works best via location assign on mobile WebViews/browsers
      try {
        window.location.href = url;
      } catch (e) {
        const a = document.createElement('a');
        a.href = url;
        a.rel = 'noopener';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
      }

      // Desktop fallback tip (no UPI app)
      const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');
      if (!isMobile) {
        this.$bvToast.toast(
          'UPI app phone pe open hoti hai. Mobile se try karo, ya UPI ID copy karke pay karo.',
          {
            title: 'Use mobile',
            variant: 'info',
            solid: true,
            autoHideDelay: 4000,
          }
        );
      }
    },
    
    formatBalance(balance) {
      if (balance === null || balance === undefined) return '0.00';
      return parseFloat(balance).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    },
    
    getStatusVariant(status) {
      switch (status) {
        case "approved":
          return "success";
        case "rejected":
          return "danger";
        default:
          return "warning";
      }
    },
    fetchRequestss() {
      this.modalLoading = true;
      axios
        .get("/money-requests", {
          params: {
            page: this.currentPage,
            perPage: this.perPage,
            sortBy: this.sortBy,
            sortDesc: this.sortDesc,
          },
        })
        .then((response) => {
          this.fetchRequests = response.data.data;
          this.totalrows = response.data.total;
          this.modalLoading = false;
        })
        .catch((error) => {
          console.error(error);
          this.modalLoading = false;
        });
    },

    openRequestModal(editId = null) {
      this.showRequestModal = true;
      this.isEdit = !!editId;
      this.currentEditId = editId;

      if (editId) {
        this.editmodalLoading = true;
        axios
          .get(`/money-requests/${editId}`)
          .then((response) => {
            const res = response.data.data; 
            this.requestData.amount = res.amount;
            this.requestData.image_path = res.image_path;
            this.requestData.image = res.image;

            this.editmodalLoading = false;
          })
          .catch((error) => {
            console.error(error);
            this.editmodalLoading = false;
          });
      } else {
        this.requestData = {
          amount: "",
          image: null,
          request_create_for: null,
          image_path: null,
        };
      }
    },
    submitRequest() {
      this.loading = true;
      const formData = new FormData();

      Object.keys(this.requestData).forEach((key) => {
        if (this.requestData[key] !== null && key !== "image_path") {
          formData.append(key, this.requestData[key]);
        }
      });

      const request = this.isEdit
        ? axios.put(`/money-requests/${this.currentEditId}`, formData)
        : axios.post("/money-requests", formData);

      request
        .then((response) => {
          this.showRequestModal = false;
          this.fetchRequestss();
          this.successMessage = this.isEdit
            ? "Fund request updated successfully!"
            : "Fund request submitted successfully!";
          this.clearSuccessMessage();
          this.loading = false;
        })
        .catch((error) => {
          this.loading = false;
          if (error.response?.data?.errors) {
            this.errors = error.response.data.errors;
          }
        });
    },
    approveRequest(request) {
              if (confirm(`Are you sure you want to approve this fund request?`)) {
        axios
          .patch(`/money-requests/${request.id}/status`, { status: "approved" })
          .then(() => {
            this.fetchRequestss();
            this.successMessage = "Fund request approved successfully!";
            this.clearSuccessMessage();
          })
          .catch((error) => {
            console.error(error);
          });
      }
    },
    rejectRequest(request) {
      this.currentRequestToReject = request;
      this.rejectReason = "";
      this.showRejectModal = true;
    },
    confirmReject() {
      axios
        .patch(`/money-requests/${this.currentRequestToReject.id}/status`, {
          status: "rejected",
          reject_reason: this.rejectReason,
        })
        .then(() => {
          this.fetchRequestss();
          this.successMessage = "Request rejected successfully!";
          this.clearSuccessMessage();
          this.showRejectModal = false;
        })
        .catch((error) => {
          console.error(error);
        });
    },
    deleteRequest(id) {
      if (confirm("Are you sure you want to delete this request?")) {
        axios
          .delete(`/money-requests/${id}`)
          .then(() => {
            this.fetchRequestss();
            this.successMessage = "Request deleted successfully!";
            this.clearSuccessMessage();
          })
          .catch((error) => {
            console.error(error);
          });
      }
    },
    formatDateLabel(value) {
      return formatHumanDate(value);
    },

    showImage(imagePath) {
      this.imagePreviewFailed = false;
      this.imagePreviewUrl = `/storage/${imagePath}`;
      this.showImageModal = true;
    },
    downloadImage() {
      const link = document.createElement("a");
      link.href = this.imagePreviewUrl;
      link.download = `receipt-${new Date().getTime()}.jpg`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    },
    openReceiptPicker() {
      const input = this.$refs.receiptInput;
      if (!input) return;
      // Allow re-selecting the same file on mobile
      try {
        input.value = '';
      } catch (_) {}
      // Synchronous user-gesture click is required on iOS/Android
      if (typeof input.showPicker === 'function') {
        try {
          input.showPicker();
          return;
        } catch (_) {}
      }
      input.click();
    },
    handleFileChange(event) {
      const file = event.target.files && event.target.files[0];
      this.requestData.image = file || null;
      if (file) this.removeError('image');
    },

    resetModal() {
      this.requestData = {
        transaction_id: "",
        amount: "",
        description: "",
        image: null,
        request_create_for: null,
        image_path: null,
      };
      this.errors = {};
      this.isEdit = false;
      this.currentEditId = null;
      if (this.$refs.receiptInput) {
        try {
          this.$refs.receiptInput.value = '';
        } catch (_) {}
      }
    },
    closeModal() {
      this.showRequestModal = false;
      this.resetModal();
    },
    clearSuccessMessage() {
      setTimeout(() => {
        this.successMessage = "";
      }, 3000);
    },
    hasErrors(field) {
      return this.errors && this.errors[field];
    },
    getErrors(field) {
      return this.errors[field][0];
    },
    removeError(field) {
      if (this.errors[field]) {
        delete this.errors[field];
      }
    },
    onSortChanged(ctx) {
      this.currentPage = 1;
      this.sortBy = ctx.sortBy;
      this.sortDesc = ctx.sortDesc;
      this.fetchRequestss();
    },
    recomputeRequestStats() {
      const rows = Array.isArray(this.fetchRequests) ? this.fetchRequests : [];
      this.totalRequests = Number(this.totalrows) > 0 ? Number(this.totalrows) : rows.length;
      this.pendingRequests = rows.filter((req) => req.status === 'pending').length;
      this.approvedRequests = rows.filter((req) => req.status === 'approved').length;
      this.rejectedRequests = rows.filter((req) => req.status === 'rejected').length;
    },
    updateStats() {
      this.fetchRequestss();
    },
  },
};
</script>

<style scoped>
/* ===== Obsidian Institutional Overrides ===== */
.mg-obsidian-screen {
  min-height: 100vh;
  background: #f4f6fb !important;
  color: #1d2438;
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 64px !important;
}

.mg-page-head {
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
  color: #059669;
  margin-bottom: 6px;
}

.mg-title {
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
  margin: 0 0 4px;
  color: #1d2438;
}

.mg-subtitle {
  font-size: 14.5px;
  color: #64748b;
  margin: 0;
}

.mg-head-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 18px;
  border-radius: 10px;
  background: #00e599;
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

.mg-btn-refresh {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 16px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #1d2438;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-refresh:hover:not(:disabled) {
  border-color: #059669;
  color: #059669;
  background: rgba(0, 229, 153, 0.08);
}

.mg-success-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 12px;
  background: rgba(0, 229, 153, 0.1);
  border: 1px solid rgba(0, 229, 153, 0.3);
  color: #059669;
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 20px;
}

.mg-kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.mg-kpi-card {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 14px;
  padding: 20px 22px;
}

.mg-kpi-card.is-accent {
  border-color: rgba(0, 229, 153, 0.32);
  background: linear-gradient(180deg, rgba(0, 229, 153, 0.07) 0%, #ffffff 100%);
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
  color: #64748b;
}

.mg-kpi-icon {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-kpi-icon.is-cyan { background: rgba(56, 189, 248, 0.14); color: #0284c7; }
.mg-kpi-icon.is-amber { background: rgba(245, 158, 11, 0.14); color: #b45309; }
.mg-kpi-icon.is-emerald-bg { background: rgba(0, 229, 153, 0.14); color: #059669; }
.mg-kpi-icon.is-rose-bg { background: rgba(244, 63, 94, 0.14); color: #e11d48; }

.mg-mini-refresh {
  background: transparent;
  border: none;
  color: #059669;
  cursor: pointer;
  padding: 4px;
}

.mg-kpi-val {
  font-family: "JetBrains Mono", monospace;
  font-size: 28px;
  font-weight: 700;
  color: #1d2438;
  line-height: 1.15;
  margin-bottom: 4px;
}

.mg-kpi-val.is-emerald { color: #059669; }
.mg-kpi-val.is-amber-txt { color: #b45309; }
.mg-kpi-val.is-rose { color: #e11d48; }

.mg-kpi-hint {
  font-size: 12px;
  color: #64748b;
}

.mg-table-shell {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 16px;
  overflow: hidden;
  padding-bottom: 12px;
}

.mg-table-head {
  padding: 18px 22px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.mg-table-head h3 {
  font-size: 16px;
  font-weight: 700;
  color: #1d2438;
  margin: 0 0 2px;
}

.mg-table-count {
  font-size: 12.5px;
  color: #64748b;
}

.mg-state-box {
  padding: 56px 24px;
  text-align: center;
  color: #64748b;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.mg-state-box h4 {
  color: #1d2438;
  margin: 4px 0 0;
  font-size: 17px;
}

.mg-state-box p {
  margin: 0;
  font-size: 13.5px;
  color: #64748b;
}

.mg-spinner {
  width: 28px;
  height: 28px;
  border: 2.5px solid rgba(15, 23, 42, 0.08);
  border-top-color: #059669;
  border-radius: 50%;
  animation: mgSpin 0.8s linear infinite;
}

.is-spinning {
  animation: mgSpin 0.8s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

.mg-table-wrap :deep(table) {
  width: 100%;
  margin: 0;
  color: #1d2438;
  background: transparent;
}

.mg-table-wrap :deep(thead th) {
  background: #ffffff !important;
  color: #64748b !important;
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  padding: 14px 20px !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-top: none !important;
}

.mg-table-wrap :deep(tbody td) {
  background: transparent !important;
  color: #1d2438 !important;
  padding: 15px 20px !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  vertical-align: middle;
  font-size: 14px;
}

.mg-table-wrap :deep(tbody tr:hover td) {
  background: #ffffff !important;
}

.mg-amount-cell {
  font-family: "JetBrains Mono", monospace;
  font-weight: 700;
  color: #1d2438;
}

.mg-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  font-weight: 700;
  text-transform: capitalize;
  padding: 4px 10px;
  border-radius: 999px;
}

.mg-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.mg-status-pill.is-pending { background: rgba(245, 158, 11, 0.14); color: #b45309; }
.mg-status-pill.is-approved { background: rgba(0, 229, 153, 0.14); color: #059669; }
.mg-status-pill.is-rejected { background: rgba(244, 63, 94, 0.14); color: #e11d48; }

.mg-reject-reason {
  font-size: 12px;
  color: #fda4af;
  margin-top: 4px;
}

.mg-receipt-btn {
  background: rgba(56, 189, 248, 0.1);
  border: 1px solid rgba(56, 189, 248, 0.28);
  color: #0284c7;
  font-size: 12.5px;
  font-weight: 600;
  padding: 5px 12px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-receipt-btn:hover {
  background: #38bdf8;
  color: #031524;
}

.mg-row-actions {
  display: inline-flex;
  gap: 8px;
}

.mg-act-approve,
.mg-act-reject,
.mg-act-edit {
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.2s ease;
}

.mg-act-approve { background: #059669; color: #03150e; }
.mg-act-approve:hover { background: #1ff0a8; }

.mg-act-reject {
  background: rgba(244, 63, 94, 0.12);
  color: #e11d48;
  border-color: rgba(244, 63, 94, 0.3);
}
.mg-act-reject:hover { background: #f43f5e; color: #ffffff; }

.mg-act-edit {
  background: rgba(56, 189, 248, 0.12);
  color: #0284c7;
  border-color: rgba(56, 189, 248, 0.3);
}

.mg-no-act {
  color: #475569;
}

/* Obsidian Pagination & v-select polish */
.mg-table-shell :deep(.showing_pagination_result) {
  color: #64748b !important;
  font-size: 13px;
}

.mg-table-shell :deep(.vs__dropdown-toggle) {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 8px !important;
  min-width: 72px;
}

.mg-table-shell :deep(.vs__selected),
.mg-table-shell :deep(.vs__open-indicator) {
  color: #1d2438 !important;
  fill: #94a3b8 !important;
}

.mg-table-shell :deep(.page-link) {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  color: #1d2438 !important;
  border-radius: 8px !important;
  margin: 0 3px;
}

.mg-table-shell :deep(.page-item.active .page-link) {
  background: #00e599 !important;
  border-color: #059669 !important;
  color: #03150e !important;
  font-weight: 700;
}

/* Custom Obsidian Popups (Receipt & Reject) */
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
  max-width: 540px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 18px;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.72);
  overflow: hidden;
}

.mg-modal-head {
  padding: 18px 22px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.mg-modal-title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-modal-badge {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(0, 229, 153, 0.12);
  border: 1px solid rgba(0, 229, 153, 0.28);
  color: #059669;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.mg-modal-badge.is-rose {
  background: rgba(244, 63, 94, 0.12);
  border-color: rgba(244, 63, 94, 0.3);
  color: #e11d48;
}

.mg-modal-head h3 {
  font-size: 16.5px;
  font-weight: 700;
  color: #1d2438;
  margin: 0 0 2px;
}

.mg-modal-head p {
  font-size: 12.5px;
  color: #64748b;
  margin: 0;
}

.mg-modal-close {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #64748b;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
}

.mg-modal-close:hover {
  color: #1d2438;
  background: #ffffff;
}

.mg-receipt-stage {
  position: relative;
  min-height: 280px;
  max-height: 62vh;
  background: #f4f6fb;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  overflow: auto;
}

.mg-receipt-img {
  position: relative;
  z-index: 2;
  max-width: 100%;
  max-height: 56vh;
  border-radius: 10px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  box-shadow: 0 12px 36px rgba(0, 0, 0, 0.5);
  object-fit: contain;
}

.mg-receipt-fallback {
  position: absolute;
  inset: 0;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #475569;
  font-size: 13px;
}

.mg-modal-body {
  padding: 20px 22px;
}

.mg-modal-label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #1d2438;
  margin-bottom: 8px;
}

.mg-modal-textarea {
  width: 100%;
  padding: 12px 14px;
  border-radius: 10px;
  background: #f4f6fb;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #1d2438;
  font-size: 14px;
  font-family: inherit;
  outline: none;
  resize: vertical;
}

.mg-modal-textarea:focus {
  border-color: #f43f5e;
  box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.14);
}

.mg-modal-foot {
  padding: 15px 22px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  background: #ffffff;
}

.mg-btn-ghost-modal {
  padding: 9px 16px;
  border-radius: 9px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #1d2438;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}

.mg-btn-ghost-modal:hover {
  background: #ffffff;
  color: #1d2438;
}

.mg-btn-danger-modal {
  padding: 9px 18px;
  border-radius: 9px;
  background: #f43f5e;
  border: none;
  color: #1d2438;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
}

.mg-btn-danger-modal:hover {
  background: #e11d48;
}

@media (max-width: 768px) {
  .mg-obsidian-screen {
    padding: 18px 16px 84px !important;
  }
}


/* Main Container */
.money-request-screen {
  background-color: #ffffff;
  color: #1d2438;
  min-height: 100vh;
  padding: 20px;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* Header Section */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
  padding: 20px;
  background: linear-gradient(145deg, #ffffff, #ffffff);
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 12px;
  box-shadow: 0 4px 10px rgba(63, 91, 217, 0.05);
}

.header-content h1.page-title {
  font-size: 28px;
  font-weight: bold;
  color: #059669;
  margin: 0 0 8px 0;
}

.header-content p.page-subtitle {
  font-size: 16px;
  color: #9ca3af;
  margin: 0;
}

.header-actions {
  display: flex;
  gap: 12px;
}

.btn-primary, .btn-secondary {
  padding: 12px 24px;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-primary {
  background: linear-gradient(145deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
}

.btn-primary:hover {
  background: linear-gradient(145deg, #00cc66, #3f5bd9);
  transform: translateY(-2px);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.btn-secondary {
  background: rgba(63, 91, 217, 0.1);
  color: #059669;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.btn-secondary:hover {
  background: rgba(63, 91, 217, 0.2);
  border-color: #059669;
}

/* Success Message */
.success-alert {
  background: rgba(63, 91, 217, 0.1);
  border: 1px solid rgba(63, 91, 217, 0.3);
  color: #059669;
  padding: 16px;
  border-radius: 8px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 12px;
  font-weight: 500;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.stat-card {
  background: linear-gradient(145deg, #ffffff, #ffffff);
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 12px;
  padding: 24px;
  text-align: center;
  transition: all 0.3s ease;
  box-shadow: 0 4px 10px rgba(63, 91, 217, 0.05);
}

.stat-card:hover {
  border-color: #059669;
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(63, 91, 217, 0.1);
}

.stat-icon {
  font-size: 32px;
  margin-bottom: 12px;
}

.stat-number {
  font-size: 32px;
  font-weight: bold;
  color: #059669;
  margin-bottom: 8px;
}

.stat-label {
  font-size: 14px;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

/* Filter Section */
.filterBox {
  background: linear-gradient(145deg, #ffffff, #ffffff);
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 12px;
  padding: 24px;
  margin-bottom: 30px;
  box-shadow: 0 4px 10px rgba(63, 91, 217, 0.05);
}

.filterBox .form-group label {
  color: #059669;
  font-weight: 600;
  margin-bottom: 8px;
}

.filterBox .form-control {
  background: #ffffff;
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 8px;
  color: #1d2438;
  padding: 12px;
}

.filterBox .form-control:focus {
  border-color: #059669;
  box-shadow: 0 0 0 0.2rem rgba(63, 91, 217, 0.25);
  background: #ffffff;
}

.filterBox .btn {
  background: linear-gradient(145deg, #3f5bd9, #00cc66);
  border: none;
  color: #0d0d1a;
  font-weight: 600;
  padding: 12px 24px;
  border-radius: 8px;
  transition: all 0.3s ease;
}

.filterBox .btn:hover {
  background: linear-gradient(145deg, #00cc66, #3f5bd9);
  transform: translateY(-2px);
}

/* Requests Container */
.requests-container {
  background: linear-gradient(145deg, #ffffff, #ffffff);
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 4px 10px rgba(63, 91, 217, 0.05);
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid rgba(63, 91, 217, 0.2);
}

.table-header h3 {
  color: #059669;
  margin: 0;
  font-size: 20px;
  font-weight: 600;
}

.btn-refresh {
  background: rgba(63, 91, 217, 0.1);
  border: 1px solid rgba(63, 91, 217, 0.3);
  color: #059669;
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-refresh:hover {
  background: rgba(63, 91, 217, 0.2);
  border-color: #059669;
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Loading States */
.loading-container {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
}

.loading-spinner {
  border: 3px solid rgba(63, 91, 217, 0.2);
  border-top: 3px solid #00ff80;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  animation: spin 1s linear infinite;
  margin: 0 auto 16px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* No Data State */
.no-data {
  text-align: center;
  padding: 60px 20px;
  color: #9ca3af;
}

.no-data-icon {
  font-size: 48px;
  margin-bottom: 16px;
}

.no-data h3 {
  color: #059669;
  margin: 0 0 8px 0;
  font-size: 20px;
}

.no-data p {
  margin: 0;
  font-size: 16px;
}

/* Table Styling */
.requests-table {
  background: transparent;
  color: #1d2438;
}

.requests-table .table {
  background: transparent !important;
  color: #1d2438 !important;
}

.requests-table .table th {
  background: rgba(63, 91, 217, 0.1) !important;
  border-color: rgba(63, 91, 217, 0.2) !important;
  color: #059669 !important;
  font-weight: 600;
  padding: 16px 12px;
}

.requests-table .table td {
  background: transparent !important;
  border-color: rgba(63, 91, 217, 0.1) !important;
  padding: 16px 12px;
  vertical-align: middle;
  color: #1d2438 !important;
}

.requests-table .table tbody tr {
  background: transparent !important;
}

.requests-table .table tbody tr:hover {
  background: rgba(63, 91, 217, 0.05) !important;
}

/* Override Bootstrap striped table styling */
.dark-table .table-striped tbody tr:nth-of-type(odd) {
  background: rgba(63, 91, 217, 0.02) !important;
}

.dark-table .table-striped tbody tr:nth-of-type(even) {
  background: transparent !important;
}

/* Ensure all table cells have dark background */
.dark-table .table tbody tr td,
.dark-table .table thead tr th {
  background-color: transparent !important;
  color: #1d2438 !important;
}

/* Badge Styling */
.badge {
  font-size: 0.85em;
  padding: 0.5em 0.8em;
  border-radius: 6px;
  font-weight: 600;
}

.badge-success {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.badge-danger {
  background: rgba(255, 59, 48, 0.2);
  color: #ff3b30;
  border: 1px solid rgba(255, 59, 48, 0.3);
}

.badge-warning {
  background: rgba(255, 149, 0, 0.2);
  color: #ff9500;
  border: 1px solid rgba(255, 149, 0, 0.3);
}

/* Button Styling */
.btn {
  padding: 8px 16px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  border: none;
  font-size: 14px;
}

.btn-success {
  background: linear-gradient(145deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
}

.btn-success:hover {
  background: linear-gradient(145deg, #00cc66, #3f5bd9);
  transform: translateY(-1px);
}

.btn-danger {
  background: linear-gradient(145deg, #ff3b30, #cc2e25);
  color: #1d2438;
}

.btn-danger:hover {
  background: linear-gradient(145deg, #cc2e25, #ff3b30);
  transform: translateY(-1px);
}

.btn-primary {
  background: linear-gradient(145deg, #007aff, #0056cc);
  color: #1d2438;
}

.btn-primary:hover {
  background: linear-gradient(145deg, #0056cc, #007aff);
  transform: translateY(-1px);
}

/* Pagination */
.pagination {
  justify-content: center;
  margin-top: 20px;
}

.page-link {
  background: rgba(63, 91, 217, 0.1);
  border: 1px solid rgba(63, 91, 217, 0.2);
  color: #059669;
  margin: 0 2px;
}

.page-link:hover {
  background: rgba(63, 91, 217, 0.2);
  border-color: #059669;
  color: #059669;
}

.page-item.active .page-link {
  background: #3f5bd9;
  border-color: #059669;
  color: #0d0d1a;
}

/* Modal Styling */
.modal-content {
  background: linear-gradient(145deg, #ffffff, #ffffff);
  border: 1px solid rgba(63, 91, 217, 0.2);
  color: #1d2438;
}

.modal-header {
  border-bottom: 1px solid rgba(63, 91, 217, 0.2);
}

.modal-title {
  color: #059669;
}

.modal-footer {
  border-top: 1px solid rgba(63, 91, 217, 0.2);
}

/* Form Controls */
.form-control {
  background: #ffffff;
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 8px;
  color: #1d2438;
  padding: 12px;
}

.form-control:focus {
  border-color: #059669;
  box-shadow: 0 0 0 0.2rem rgba(63, 91, 217, 0.25);
  background: #ffffff;
}

.form-control::placeholder {
  color: #9ca3af;
}

/* Balance Stat Card Styles */
.balance-stat-card {
  background: linear-gradient(135deg, rgba(63, 91, 217, 0.1), rgba(0, 204, 102, 0.05)) !important;
  border: 1px solid rgba(63, 91, 217, 0.3) !important;
  position: relative;
  overflow: hidden;
}

.balance-stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #3f5bd9, #00cc66);
}

.balance-stat-card:hover {
  border-color: rgba(63, 91, 217, 0.5) !important;
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.2) !important;
  transform: translateY(-3px) !important;
}

.balance-amount {
  color: #059669 !important;
  text-shadow: 0 0 10px rgba(0, 255, 128, 0.3);
  font-weight: 700 !important;
}

.refresh-btn-mini {
  background: rgba(63, 91, 217, 0.1);
  border: 1px solid rgba(63, 91, 217, 0.3);
  color: #059669;
  padding: 2px 4px;
  border-radius: 4px;
  font-size: 10px;
  cursor: pointer;
  transition: all 0.3s ease;
  margin-left: 8px;
  display: inline-flex;
  align-items: center;
}

.refresh-btn-mini:hover:not(:disabled) {
  background: rgba(63, 91, 217, 0.2);
  border-color: rgba(63, 91, 217, 0.5);
  transform: scale(1.1);
}

.refresh-btn-mini:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 768px) {
  .money-request-screen {
    padding: 16px;
  }
  
  .page-header {
    flex-direction: column;
    gap: 16px;
    text-align: center;
  }
  
  .header-actions {
    flex-direction: column;
    width: 100%;
  }
  
  .btn-primary, .btn-secondary {
    width: 100%;
    justify-content: center;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  
  .filterBox {
    padding: 16px;
  }
  
  .requests-container {
    padding: 16px;
  }
  
  .table-header {
    flex-direction: column;
    gap: 12px;
    text-align: center;
  }
}

/* Utility Classes */
.cursor-pointer {
  cursor: pointer;
}

.text-primary {
  color: #059669 !important;
}

.text-danger {
  color: #ff3b30 !important;
}

.text-muted {
  color: #9ca3af !important;
}

.font-weight-bold {
  font-weight: 600;
}

.ml-1 {
  margin-left: 8px;
}

.mt-1 {
  margin-top: 8px;
}

.mb-2 {
  margin-bottom: 16px;
}

.mx-2 {
  margin-left: 16px;
  margin-right: 16px;
}

.d-flex {
  display: flex;
}

.justify-content-center {
  justify-content: center;
}

.justify-content-end {
  justify-content: flex-end;
}

.align-items-center {
  align-items: center;
}

.text-center {
  text-align: center;
}

.img-fluid {
  max-width: 100%;
  height: auto;
}

/* Admin Payment Details Section */
.admin-payment-section {
  background: rgba(0, 0, 0, 0.4);
  border: 1px solid rgba(63, 91, 217, 0.4);
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 24px;
  backdrop-filter: blur(10px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
}

.section-header {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
}

.section-icon {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #3f5bd9 0%, #00d4aa 100%);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #0f0f23;
  font-size: 20px;
}

.section-title h4 {
  margin: 0;
  color: #1d2438;
  font-size: 1.25rem;
  font-weight: 600;
}



.payment-details-grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 12px;
  margin-bottom: 24px;
}



.detail-item {
  background: rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(63, 91, 217, 0.3);
  border-radius: 12px;
  padding: 16px;
  position: relative;
  transition: all 0.3s ease;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
}

.detail-item:hover {
  border-color: rgba(63, 91, 217, 0.4);
  background: rgba(0, 0, 0, 0.4);
}

.detail-label {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #a1a1a1;
  font-size: 0.875rem;
  font-weight: 500;
  margin-bottom: 8px;
}

.detail-value {
  color: #1d2438;
  font-size: 1rem;
  font-weight: 600;
  font-family: 'Courier New', monospace;
  letter-spacing: 0.5px;
}

.clickable-value {
  cursor: pointer;
  position: relative;
  padding: 8px 12px;
  border-radius: 8px;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: rgba(63, 91, 217, 0.1);
  border: 1px solid rgba(63, 91, 217, 0.2);
}

.clickable-value:hover {
  background: rgba(63, 91, 217, 0.2);
  border-color: rgba(63, 91, 217, 0.4);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(63, 91, 217, 0.2);
}

.copy-icon {
  color: rgba(0, 255, 128, 0.7);
  font-size: 14px;
  margin-left: 8px;
  opacity: 0.7;
  transition: all 0.3s ease;
}

.clickable-value:hover .copy-icon {
  opacity: 1;
  color: #059669;
  transform: scale(1.1);
}

.detail-lock {
  position: absolute;
  top: 12px;
  right: 12px;
  color: rgba(0, 255, 128, 0.6);
  font-size: 14px;
}

/* Barcode Image Styles */
.barcode-preview {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 8px;
}

.barcode-thumbnail {
  width: 60px;
  height: 40px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid rgba(63, 91, 217, 0.3);
  background: #ffffff;
}

.view-barcode-btn {
  background: linear-gradient(135deg, #3f5bd9 0%, #00d4aa 100%);
  color: #0f0f23;
  border: none;
  border-radius: 6px;
  padding: 6px 12px;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 60px;
  justify-content: center;
}

.view-barcode-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(63, 91, 217, 0.3);
}

.view-barcode-btn:active {
  transform: translateY(0);
}

/* UPI app deep-link launch */
.upi-pay-launch {
  margin: 4px 0 18px;
  padding: 14px;
  border-radius: 14px;
  border: 1px solid rgba(5, 150, 105, 0.35);
  background: linear-gradient(145deg, rgba(5, 150, 105, 0.12), rgba(63, 91, 217, 0.1));
  display: flex;
  flex-direction: column;
  gap: 10px;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  overflow: hidden;
}

.upi-pay-launch__copy {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.upi-pay-launch__copy strong {
  color: #059669;
  font-size: 0.92rem;
  font-weight: 700;
  line-height: 1.3;
}

.upi-pay-launch__desc {
  color: #5c6478;
  font-size: 0.8rem;
  line-height: 1.4;
}

.upi-pay-main-btn {
  width: 100%;
  min-height: 48px;
  border: none;
  border-radius: 12px;
  padding: 12px 14px;
  font-size: 0.95rem;
  font-weight: 700;
  color: #ffffff;
  background: linear-gradient(135deg, #059669 0%, #10b981 55%, #34d399 100%);
  box-shadow: 0 8px 20px rgba(5, 150, 105, 0.28);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  -webkit-tap-highlight-color: transparent;
  touch-action: manipulation;
}

.upi-pay-main-btn__label {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 6px 8px;
  min-width: 0;
  text-align: center;
  line-height: 1.25;
}

.upi-pay-main-btn__amt {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.22);
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.01em;
}

.upi-pay-main-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 24px rgba(5, 150, 105, 0.35);
}

.upi-pay-main-btn:active {
  transform: translateY(0);
}

.upi-app-row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  width: 100%;
}

.upi-app-chip {
  border: 1px solid rgba(63, 91, 217, 0.25);
  background: rgba(255, 255, 255, 0.92);
  color: #1d2438;
  border-radius: 10px;
  min-height: 42px;
  padding: 8px 6px;
  font-size: 0.75rem;
  font-weight: 700;
  line-height: 1.2;
  cursor: pointer;
  transition: all 0.2s ease;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  -webkit-tap-highlight-color: transparent;
  touch-action: manipulation;
}

.upi-app-chip:hover {
  transform: translateY(-1px);
  border-color: rgba(63, 91, 217, 0.45);
}

.upi-app-chip.is-phonepe {
  border-color: rgba(91, 33, 182, 0.35);
  color: #5b21b6;
}

.upi-app-chip.is-gpay {
  border-color: rgba(37, 99, 235, 0.35);
  color: #1d4ed8;
}

.upi-app-chip.is-paytm {
  border-color: rgba(2, 132, 199, 0.35);
  color: #0369a1;
}

.upi-pay-hint {
  margin: 0;
  font-size: 0.75rem;
  line-height: 1.4;
  color: #92400e;
  background: rgba(251, 191, 36, 0.15);
  border: 1px solid rgba(251, 191, 36, 0.35);
  border-radius: 8px;
  padding: 8px 10px;
}

@media (max-width: 768px) {
  .upi-pay-launch {
    margin: 2px 0 14px;
    padding: 12px;
    gap: 8px;
    border-radius: 12px;
  }

  .upi-pay-launch__copy strong {
    font-size: 0.88rem;
  }

  .upi-pay-launch__desc {
    font-size: 0.74rem;
  }

  .upi-pay-main-btn {
    min-height: 46px;
    padding: 11px 12px;
    font-size: 0.9rem;
    gap: 8px;
  }

  .upi-app-row {
    gap: 6px;
  }

  .upi-app-chip {
    min-height: 40px;
    padding: 8px 4px;
    font-size: 0.72rem;
  }

  .upi-pay-hint {
    font-size: 0.72rem;
    padding: 7px 9px;
  }
}

@media (max-width: 480px) {
  .upi-pay-launch {
    padding: 10px;
  }

  .upi-pay-main-btn {
    border-radius: 11px;
  }

  .upi-pay-main-btn__amt {
    font-size: 0.78rem;
  }

  /* Keep 3 chips in one row — stacking makes the modal too tall */
  .upi-app-row {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

/* Barcode Modal Styles */
.barcode-modal-image {
  max-width: 100%;
  height: auto;
  border-radius: 12px;
  border: 2px solid rgba(63, 91, 217, 0.3);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

/* Ensure barcode modal is visible */
.barcode-modal .modal-content {
  background: #ffffff !important;
  border: 1px solid rgba(63, 91, 217, 0.3) !important;
  color: #1d2438 !important;
}

.barcode-modal .modal-header {
  background: linear-gradient(135deg, rgba(63, 91, 217, 0.1) 0%, rgba(0, 212, 170, 0.1) 100%);
  border-bottom: 1px solid rgba(63, 91, 217, 0.2);
}

.barcode-modal .modal-title {
  color: #059669;
  font-weight: 600;
}

.barcode-modal .modal-body {
  background: #ffffff !important;
  padding: 24px;
}

/* Responsive Design for Admin Payment Section */
@media (max-width: 1400px) {
  .payment-details-grid {
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
  }
  
  .detail-item {
    padding: 14px;
  }
}

@media (max-width: 1200px) {
  .payment-details-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
  }
  
  .wide-modal .modal-dialog {
    max-width: 90vw !important;
    width: 90vw !important;
  }
}

@media (max-width: 992px) {
  .payment-details-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
  }
  
  .wide-modal .modal-dialog {
    max-width: 95vw !important;
    width: 95vw !important;
  }
  
  .admin-payment-section {
    padding: 20px;
  }
}

@media (max-width: 768px) {
  .admin-payment-section {
    padding: 16px;
    margin-bottom: 16px;
  }
  
  .section-header {
    flex-direction: row;
    align-items: center;
    gap: 12px;
  }
  
  .section-icon {
    width: 40px;
    height: 40px;
    font-size: 16px;
    flex-shrink: 0;
  }
  
  .payment-details-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .barcode-item {
    grid-column: 1 / -1;
  }
  
  .detail-item {
    padding: 12px;
    min-width: 0;
  }
  
  .detail-value {
    font-size: 0.9rem;
    word-break: break-word;
  }
  
  .clickable-value {
    padding: 6px 8px;
    flex-direction: row;
    gap: 6px;
    text-align: left;
    min-width: 0;
  }
  
  .copy-icon {
    margin-left: auto;
    margin-top: 0;
    flex-shrink: 0;
  }
  
  .barcode-preview {
    flex-direction: row;
    align-items: center;
    gap: 8px;
  }
  
  .barcode-thumbnail {
    width: 50px;
    height: 35px;
  }
  
  .view-barcode-btn {
    min-width: 50px;
    min-height: 36px;
    padding: 6px 10px;
    font-size: 0.72rem;
  }
}

@media (max-width: 576px) {
  .wide-modal .modal-dialog {
    max-width: 98vw !important;
    width: 98vw !important;
    margin: 10px;
  }
  
  .admin-payment-section {
    padding: 12px;
    margin-bottom: 12px;
  }
  
  .section-title h4 {
    font-size: 1.1rem;
  }
  
  .payment-details-grid {
    grid-template-columns: 1fr;
    gap: 8px;
  }
  
  .detail-item {
    padding: 10px;
  }
  
  .detail-label {
    font-size: 0.8rem;
  }
  
  .detail-value {
    font-size: 0.85rem;
  }
  
  .clickable-value {
    padding: 8px;
    justify-content: space-between;
    flex-direction: row;
  }
  
  .copy-icon {
    margin-left: 8px;
    margin-top: 0;
  }
  
  .barcode-preview {
    flex-direction: row;
    gap: 8px;
    justify-content: center;
  }
  
  .barcode-thumbnail {
    width: 45px;
    height: 30px;
  }
  
  .view-barcode-btn {
    min-width: 45px;
    padding: 3px 6px;
    font-size: 0.65rem;
  }
}

@media (max-width: 480px) {
  .wide-modal .modal-dialog {
    max-width: 100vw !important;
    width: 100vw !important;
    margin: 0;
    border-radius: 0;
  }
  
  .admin-payment-section {
    padding: 10px;
    border-radius: 12px;
  }
  
  .section-header {
    gap: 8px;
  }
  
  .section-icon {
    width: 36px;
    height: 36px;
    font-size: 14px;
  }
  
  .section-title h4 {
    font-size: 1rem;
  }
  
  .detail-item {
    padding: 8px;
    border-radius: 8px;
  }
  
  .detail-label {
    font-size: 0.75rem;
    margin-bottom: 6px;
  }
  
  .detail-value {
    font-size: 0.8rem;
  }
  
  .clickable-value {
    padding: 6px;
  }
  
  .barcode-thumbnail {
    width: 40px;
    height: 28px;
  }
  
  .view-barcode-btn {
    min-width: 40px;
    padding: 2px 4px;
    font-size: 0.6rem;
  }
}

/* Modern Modal Styles */
.modern-modal .modal-dialog {
  max-width: 600px;
}

.wide-modal .modal-dialog {
  max-width: 95vw !important;
  width: 95vw !important;
  margin: 0 auto;
}

/* Enhanced Modal Responsiveness */
@media (max-width: 1400px) {
  .wide-modal .modal-dialog {
    max-width: 92vw !important;
    width: 92vw !important;
  }
}

@media (max-width: 1200px) {
  .wide-modal .modal-dialog {
    max-width: 90vw !important;
    width: 90vw !important;
  }
  
  .modern-modal .modal-content {
    border-radius: 16px;
  }
}

@media (max-width: 992px) {
  .wide-modal .modal-dialog {
    max-width: 95vw !important;
    width: 95vw !important;
  }
  
  .modal-header-content {
    padding: 20px;
  }
  
  .modal-icon {
    width: 45px;
    height: 45px;
    font-size: 18px;
  }
  
  .modal-title {
    font-size: 1.3rem;
  }
}

@media (max-width: 768px) {
  .wide-modal .modal-dialog {
    max-width: 98vw !important;
    width: 98vw !important;
    margin: 10px;
  }
  
  .modal-header-content {
    padding: 16px;
    flex-direction: column;
    gap: 12px;
  }
  
  .modal-icon {
    width: 40px;
    height: 40px;
    font-size: 16px;
  }
  
  .modal-title {
    font-size: 1.2rem;
  }
  
  .modal-subtitle {
    font-size: 0.85rem;
  }
}

@media (max-width: 576px) {
  .wide-modal .modal-dialog {
    max-width: 100vw !important;
    width: 100vw !important;
    margin: 0;
    border-radius: 0;
  }
  
  .modern-modal .modal-content {
    border-radius: 0;
  }
  
  .modal-header-content {
    padding: 12px;
  }
  
  .modal-icon {
    width: 36px;
    height: 36px;
    font-size: 14px;
  }
  
  .modal-title {
    font-size: 1.1rem;
  }
  
  .modal-subtitle {
    font-size: 0.8rem;
  }
}

.modern-modal .modal-content {
  background: #ffffff !important;
  border: 1px solid rgba(63, 91, 217, 0.3) !important;
  border-radius: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8) !important;
  overflow: hidden;
}

.modern-modal .modal-body {
  background: #ffffff !important;
  color: #1d2438 !important;
}

.modal-header-content {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 24px;
  background: linear-gradient(135deg, rgba(63, 91, 217, 0.1) 0%, rgba(0, 212, 170, 0.1) 100%);
  border-bottom: 1px solid rgba(63, 91, 217, 0.2);
}

.modal-icon {
  width: 50px;
  height: 50px;
  background: linear-gradient(135deg, #3f5bd9, #00d4aa);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: #1a1a2e;
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
}

.modal-title-section {
  flex: 1;
}

.modal-title {
  margin: 0 0 4px 0;
  color: #059669;
  font-size: 1.5rem;
  font-weight: 700;
}

.modal-subtitle {
  margin: 0;
  color: #a1a1a1;
  font-size: 0.9rem;
}

.modal-close-btn {
  width: 40px;
  height: 40px;
  background: #ffffff;
  border: none;
  border-radius: 50%;
  color: #a1a1a1;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-close-btn:hover {
  background: rgba(255, 77, 77, 0.2);
  color: #ff4d4d;
  transform: rotate(90deg);
}

/* Loading Container */
.loading-container {
  text-align: center;
  padding: 60px 20px;
}

.loading-spinner {
  font-size: 3rem;
  color: #059669;
  margin-bottom: 20px;
}

.loading-text {
  color: #a1a1a1;
  font-size: 1.1rem;
  margin: 0;
}

/* Form Container */
.money-form-container {
  padding: 30px;
  background: #ffffff !important;
}

/* Form Styles */
.money-form {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.form-group-modern {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-label-modern {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #e0e0e0;
  font-weight: 600;
  font-size: 0.95rem;
}

.form-label-modern i {
  color: #059669;
  font-size: 0.9rem;
}

.input-wrapper {
  position: relative;
}

.form-input-modern,
.form-textarea-modern {
  width: 100%;
  padding: 16px 50px 16px 16px;
  background: #ffffff !important;
  border: 1px solid rgba(63, 91, 217, 0.3) !important;
  border-radius: 12px;
  color: #1d2438 !important;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.form-input-modern:focus,
.form-textarea-modern:focus {
  outline: none !important;
  border-color: #059669 !important;
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.2) !important;
  background: rgba(0, 0, 0, 0.4) !important;
}

.form-input-modern.error,
.form-textarea-modern.error {
  border-color: #e11d48 !important;
  box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.2) !important;
  background: #ffffff !important;
}

.form-textarea-modern {
  resize: vertical;
  min-height: 100px;
  padding-right: 16px;
}

.form-input-modern::placeholder,
.form-textarea-modern::placeholder {
  color: #a1a1a1 !important;
  opacity: 1 !important;
}

.input-icon {
  position: absolute;
  right: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #059669;
  font-size: 0.9rem;
}

.input-help {
  color: #a1a1a1;
  font-size: 0.85rem;
  line-height: 1.4;
}

.error-text {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #e11d48;
  font-size: 0.85rem;
}

/* File Upload Styles — mobile-safe: real hit target, not 0×0 + label */
.file-upload-wrapper {
  position: relative;
  isolation: isolate;
  border-radius: 12px;
  overflow: hidden;
  -webkit-tap-highlight-color: rgba(5, 150, 105, 0.15);
}

.file-input-overlay {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  margin: 0;
  padding: 0;
  opacity: 0.01;
  cursor: pointer;
  z-index: 5;
  font-size: 32px; /* iOS enlarges the tap target for file inputs */
  border: 0;
  background: transparent;
}

.file-upload-area {
  display: block;
  position: relative;
  z-index: 1;
  padding: 28px 18px;
  background: #ffffff !important;
  border: 2px dashed rgba(63, 91, 217, 0.4) !important;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  text-align: center;
  touch-action: manipulation;
  user-select: none;
  -webkit-user-select: none;
}

.file-upload-area:hover,
.file-upload-wrapper:active .file-upload-area {
  border-color: #059669 !important;
  background: rgba(63, 91, 217, 0.08) !important;
}

.file-upload-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  pointer-events: none; /* let taps hit the overlay input */
}

.file-browse-btn {
  pointer-events: auto;
  position: relative;
  z-index: 6;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 4px;
  padding: 10px 16px;
  border-radius: 10px;
  border: 1px solid rgba(5, 150, 105, 0.35);
  background: #059669;
  color: #fff;
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
}

.file-browse-btn:active {
  transform: scale(0.98);
}

.file-upload-icon {
  font-size: 2.5rem;
  color: #059669;
}

.file-upload-text {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.upload-title {
  color: #0f172a;
  font-weight: 700;
  font-size: 1rem;
}

.upload-subtitle {
  color: #64748b;
  font-size: 0.85rem;
}

.file-selected {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #059669;
  font-weight: 600;
  margin-top: 12px;
  padding: 0 8px;
  word-break: break-all;
  pointer-events: none;
}

@media (max-width: 768px) {
  .file-upload-area {
    padding: 24px 14px;
    min-height: 148px;
  }

  .file-browse-btn {
    min-height: 44px;
    padding: 12px 18px;
    font-size: 0.95rem;
  }
}

.current-receipt {
  margin-top: 12px;
}

.view-receipt-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(0, 191, 255, 0.2);
  color: #00bfff;
  border: 1px solid rgba(0, 191, 255, 0.3);
  padding: 8px 16px;
  border-radius: 8px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
}

.view-receipt-btn:hover {
  background: rgba(0, 191, 255, 0.3);
  border-color: rgba(0, 191, 255, 0.5);
}

/* Form Actions */
.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 16px;
  margin-top: 20px;
  padding-top: 20px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
}

.btn-cancel {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #ffffff;
  color: #a1a1a1;
  border: 1px solid rgba(15, 23, 42, 0.08);
  padding: 12px 24px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-cancel:hover {
  background: #ffffff;
  color: #1d2438;
  transform: translateY(-2px);
}

.btn-submit {
  display: flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #3f5bd9, #00d4aa);
  color: #1a1a2e;
  border: none;
  padding: 12px 24px;
  border-radius: 10px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
}

.btn-submit:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 35px rgba(63, 91, 217, 0.4);
}

.btn-submit:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

.btn-loading,
.btn-content {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Responsive Design */
@media (max-width: 768px) {
  .modal-header-content {
    padding: 16px;
    gap: 12px;
  }
  
  .modal-icon {
    width: 40px;
    height: 40px;
    font-size: 16px;
  }
  
  .modal-title {
    font-size: 1.2rem;
  }
  
  .money-form-container {
    padding: 14px 12px 18px;
  }

  .form-group-modern {
    margin-bottom: 14px;
  }
  
  .form-row {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  
  .form-actions {
    flex-direction: column;
    gap: 10px;
    margin-top: 14px;
    padding-top: 14px;
  }

  .btn-cancel,
  .btn-submit {
    width: 100%;
    justify-content: center;
    min-height: 46px;
  }
}

/* ===== Admin Money Request UI Polish (matches UserManagement) ===== */
.money-request-screen:not(.gt-user-mobile-page) {
  background: #f4f7fc !important;
  padding: 24px 28px 64px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-page-head {
  background: #ffffff !important;
  border: 1px solid #e2e8f0 !important;
  border-radius: 18px !important;
  padding: 22px 26px !important;
  margin-bottom: 20px !important;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04) !important;
  align-items: center !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-eyebrow {
  font-size: 11px !important;
  font-weight: 800 !important;
  letter-spacing: 0.12em !important;
  color: #2563eb !important;
  margin-bottom: 4px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-title {
  font-size: 24px !important;
  font-weight: 800 !important;
  color: #0f172a !important;
  letter-spacing: -0.02em !important;
  margin: 0 0 4px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-subtitle {
  font-size: 13.5px !important;
  color: #64748b !important;
  margin: 0 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-btn-refresh {
  background: #ffffff !important;
  border: 1.5px solid #cbd5e1 !important;
  color: #1e293b !important;
  border-radius: 10px !important;
  padding: 9px 15px !important;
  font-size: 13px !important;
  font-weight: 700 !important;
  transition: all 0.16s ease !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-btn-refresh:hover:not(:disabled) {
  background: #eff6ff !important;
  border-color: #2563eb !important;
  color: #1d4ed8 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-grid {
  display: grid !important;
  grid-template-columns: repeat(4, 1fr) !important;
  gap: 16px !important;
  margin-bottom: 20px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-card {
  background: #ffffff !important;
  border: 1px solid #e2e8f0 !important;
  border-radius: 16px !important;
  padding: 18px 20px !important;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04) !important;
  transition: transform 0.18s ease, box-shadow 0.18s ease !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-card:hover {
  transform: translateY(-2px) !important;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08) !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-label {
  font-size: 12.5px !important;
  font-weight: 700 !important;
  color: #64748b !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-val {
  font-size: 26px !important;
  font-weight: 800 !important;
  color: #0f172a !important;
  margin: 6px 0 2px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-val.is-amber-txt {
  color: #d97706 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-val.is-emerald {
  color: #059669 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-val.is-rose {
  color: #dc2626 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-icon {
  width: 40px !important;
  height: 40px !important;
  border-radius: 12px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-icon.is-cyan {
  background: #eff6ff !important;
  color: #2563eb !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-icon.is-amber {
  background: #fffbeb !important;
  color: #d97706 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-icon.is-emerald-bg {
  background: #ecfdf5 !important;
  color: #059669 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-kpi-icon.is-rose-bg {
  background: #fef2f2 !important;
  color: #dc2626 !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-table-shell {
  background: #ffffff !important;
  border: 1px solid #e2e8f0 !important;
  border-radius: 18px !important;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04) !important;
  overflow: hidden !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-table-head {
  padding: 16px 22px !important;
  border-bottom: 1px solid #f1f5f9 !important;
  background: #ffffff !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-table-head h3 {
  font-size: 16px !important;
  font-weight: 800 !important;
  color: #0f172a !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-table thead th {
  background: #f8fafc !important;
  color: #64748b !important;
  font-size: 11px !important;
  font-weight: 700 !important;
  text-transform: uppercase !important;
  letter-spacing: 0.06em !important;
  border-bottom: 1px solid #e2e8f0 !important;
  padding: 13px 16px !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-table tbody td {
  padding: 14px 16px !important;
  border-bottom: 1px solid #f1f5f9 !important;
  color: #1e293b !important;
  font-size: 13.5px !important;
  vertical-align: middle !important;
}

.money-request-screen:not(.gt-user-mobile-page) .mg-table tbody tr:hover {
  background: #f8fafc !important;
}

@media (max-width: 1024px) {
  .money-request-screen:not(.gt-user-mobile-page) .mg-kpi-grid {
    grid-template-columns: repeat(2, 1fr) !important;
  }
}

@media (max-width: 640px) {
  .money-request-screen:not(.gt-user-mobile-page) {
    padding: 16px 14px 80px !important;
  }
  .money-request-screen:not(.gt-user-mobile-page) .mg-kpi-grid {
    grid-template-columns: 1fr !important;
  }
}
</style>