<template>
  <div class="user-management-screen">
    <!-- Header Section -->
    <div class="page-header">
      <div class="header-content">
        <h1 class="page-title">👥 User Management</h1>
        <p class="page-subtitle">Manage all registered users and their accounts</p>
      </div>
      <div class="header-actions">
        <button class="btn-primary" @click="showAddUserModal = true">
          <i class="fa-solid fa-user-plus"></i> Add User
        </button>
      </div>
    </div>

    <!-- Search and Filters -->
    <div class="search-filters">
      <div class="search-box">
        <i class="fa-solid fa-search search-icon"></i>
        <input 
          type="text" 
          v-model="searchQuery" 
          placeholder="Search users by name, email, or phone..."
          class="search-input"
        />
      </div>
      
      <div class="filter-options">
        <select v-model="statusFilter" class="filter-select">
          <option value="all">All Users</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="suspended">Suspended</option>
        </select>
        
        <select v-model="roleFilter" class="filter-select">
          <option value="all">All Roles</option>
          <option value="admin">Admin</option>
          <option value="user">User</option>
        </select>
        
        <button class="btn-secondary" @click="resetFilters">
          <i class="fa-solid fa-rotate"></i> Reset
        </button>
      </div>
    </div>

    <!-- Users Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-content">
          <h3 class="stat-number">{{ totalUsers }}</h3>
          <p class="stat-label">Total Users</p>
        </div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-content">
          <h3 class="stat-number">{{ activeUsers }}</h3>
          <p class="stat-label">Active Users</p>
        </div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">👑</div>
        <div class="stat-content">
          <h3 class="stat-number">{{ adminUsers }}</h3>
          <p class="stat-label">Admin Users</p>
        </div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-content">
          <h3 class="stat-number">{{ newUsersThisMonth }}</h3>
          <p class="stat-label">New This Month</p>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="users-container">
      
      <!-- Mobile Navigation Component -->
      <AdminMobileNav />
      <div class="table-header">
        <h3>Users List ({{ filteredUsers.length }})</h3>
        <div class="table-actions">
          <button class="btn-refresh" @click="fetchUsers" :disabled="loading">
            <i class="fa-solid fa-rotate" :class="{ 'fa-spin': loading }"></i>
            {{ loading ? 'Loading...' : 'Refresh' }}
          </button>
          <button class="btn-export" @click="exportUsers">
            <i class="fa-solid fa-file-excel"></i> Export Excel
          </button>
          <button class="btn-export btn-export-pdf" @click="exportUsersPDF">
            <i class="fa-solid fa-file-pdf"></i> Export PDF
          </button>
        </div>
      </div>
      
      <div v-if="loading" class="no-users">
        <div class="no-users-icon">🔄</div>
        <h3>Loading users...</h3>
        <p>Please wait while we fetch the data.</p>
      </div>
      
      <div v-else-if="error" class="no-users">
        <div class="no-users-icon">❌</div>
        <h3>Error: {{ error }}</h3>
        <p>Failed to load users. Please try again later.</p>
      </div>
      
      <div v-else-if="filteredUsers.length === 0" class="no-users">
        <div class="no-users-icon">👥</div>
        <h3>No users found</h3>
        <p>Try adjusting your search or filters</p>
      </div>
      
      <div v-else class="users-table">
        <div class="table-row header-row">
          <div class="col-user">User</div>
          <div class="col-email">Email</div>
          <div class="col-phone">Phone</div>
          <div class="col-role">Role</div>
          <div class="col-status">Status</div>
          <div class="col-joined">Joined</div>
          <div class="col-actions">Actions</div>
        </div>
        
        <div 
          v-for="user in paginatedUsers" 
          :key="user.id" 
          class="table-row user-row"
          :class="{ 'user-inactive': user.status === 'inactive', 'user-suspended': user.status === 'suspended' }"
        >
          <div class="col-user">
            <div class="user-info">
              <img 
                :src="user.avatar" 
                :alt="user.name" 
                class="user-avatar" 
                @error="handleProfileImageError($event, user.name)"
                @load="() => console.log(`Profile image loaded successfully for ${user.name}:`, user.avatar)"
              />
              <div class="user-details">
                <h4 class="user-name">{{ user.name }}</h4>
                <p class="user-id">ID: {{ user.id }}</p>
              </div>
            </div>
          </div>
          
          <div class="col-email">
            <span class="email-text">{{ user.email }}</span>
          </div>
          
          <div class="col-phone">
            <span class="phone-text">{{ user.phone || 'N/A' }}</span>
          </div>
          
          <div class="col-role">
            <span class="role-badge" :class="getRoleClass(user.role)">
              {{ user.role }}
            </span>
          </div>
          
          <div class="col-status">
            <span class="status-badge" :class="getStatusClass(user.status)">
              {{ user.status }}
            </span>
          </div>
          
          <div class="col-joined">
            <span class="date-text">{{ formatDate(user.created_at) }}</span>
          </div>
          
          <div class="col-actions">
            <div class="action-buttons">
              <button class="btn-action btn-view" @click="viewUser(user)" title="View Details" :disabled="isViewingUser">
                <i class="fa-solid fa-eye" :class="{ 'fa-spin': isViewingUser }"></i>
              </button>
              <button class="btn-action btn-edit" @click="editUser(user)" title="Edit User">
                <i class="fa-solid fa-edit"></i>
              </button>
              <button
                v-if="user.status === 'active'"
                class="btn-action btn-deactivate"
                @click="toggleUserStatus(user, 'inactive')"
                title="Set Inactive"
              >
                <i class="fa-solid fa-pause"></i>
              </button>
              <button
                v-else
                class="btn-action btn-activate"
                @click="toggleUserStatus(user, 'active')"
                title="Set Active"
              >
                <i class="fa-solid fa-play"></i>
              </button>
              <button 
                class="btn-action btn-delete" 
                @click="deleteUser(user)"
                title="Delete User"
              >
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Pagination -->
      <div v-if="totalPages > 1" class="pagination">
        <button 
          class="btn-page" 
          :disabled="currentPage === 1"
          @click="currentPage = 1"
        >
          <i class="fa-solid fa-angles-left"></i>
        </button>
        <button 
          class="btn-page" 
          :disabled="currentPage === 1"
          @click="currentPage--"
        >
          <i class="fa-solid fa-angle-left"></i>
        </button>
        
        <span class="page-info">
          Page {{ currentPage }} of {{ totalPages }}
        </span>
        
        <button 
          class="btn-page" 
          :disabled="currentPage === totalPages"
          @click="currentPage++"
        >
          <i class="fa-solid fa-angle-right"></i>
        </button>
        <button 
          class="btn-page" 
          :disabled="currentPage === totalPages"
          @click="currentPage = totalPages"
        >
          <i class="fa-solid fa-angles-right"></i>
        </button>
      </div>
    </div>

    <!-- Add User Modal -->
    <div v-if="showAddUserModal" class="modal-overlay" @click="closeAddUserModal">
      <div class="modal-content" @click.stop ref="addUserModalRef">
        <div class="modal-header">
          <h3>Add New User</h3>
          <button class="close-btn" @click="closeAddUserModal">&times;</button>
        </div>
        <div class="modal-body">
          <form @submit.prevent="addNewUser" class="user-form">
            <div class="form-row">
              <div class="form-group">
                <label for="name">Full Name *</label>
                <input 
                  type="text" 
                  id="name" 
                  v-model="newUser.name" 
                  required 
                  class="form-control"
                  placeholder="Enter full name"
                />
              </div>
              
              <div class="form-group">
                <label for="email">Email Address *</label>
                <input 
                  type="email" 
                  id="email" 
                  v-model="newUser.email" 
                  required 
                  class="form-control"
                  placeholder="Enter email address"
                />
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input 
                  type="tel" 
                  id="phone" 
                  v-model="newUser.phone" 
                  required 
                  class="form-control"
                  placeholder="Enter phone number"
                />
              </div>
              
              <div class="form-group">
                <label for="role">User Role *</label>
                <select id="role" v-model="newUser.role" required class="form-control">
                  <option value="">Select Role</option>
                  <option value="user">👤 User</option>
                  <option value="admin">👑 Admin</option>
                </select>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="status">Account Status *</label>
                <select id="status" v-model="newUser.status" required class="form-control">
                  <option value="">Select Status</option>
                  <option value="active">✅ Active</option>
                  <option value="inactive">⏸️ Inactive</option>
                  <option value="suspended">🚫 Suspended</option>
                </select>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="password">Password *</label>
                <input 
                  type="password" 
                  id="password" 
                  v-model="newUser.password" 
                  required 
                  class="form-control"
                  placeholder="Enter password (min 6 characters)"
                  minlength="6"
                />
                <small class="form-help">Password must be at least 6 characters long</small>
              </div>
              
              <div class="form-group">
                <label for="confirmPassword">Confirm Password *</label>
                <input 
                  type="password" 
                  id="confirmPassword" 
                  v-model="newUser.confirmPassword" 
                  required 
                  class="form-control"
                  placeholder="Confirm your password"
                  minlength="6"
                />
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group full-width">
                <label for="profile_image">
                  <i class="fa-solid fa-camera me-2"></i>
                  Profile Image
                </label>
                <div class="profile-upload-container">
                  <input 
                    type="file" 
                    id="profile_image" 
                    @change="handleProfileImageUpload" 
                    accept="image/*"
                    class="form-control file-input"
                  />
                  <div class="upload-preview" v-if="newUser.profile_image">
                    <img 
                      :src="getImagePreview(newUser.profile_image)" 
                      alt="Preview" 
                      class="preview-image"
                    />
                    <button 
                      type="button" 
                      @click="removeProfileImage" 
                      class="remove-image-btn"
                      title="Remove Image"
                    >
                      <i class="fa-solid fa-times"></i>
                    </button>
                  </div>
                </div>
                <small class="form-help">
                  <i class="fa-solid fa-info-circle me-1"></i>
                  Upload profile picture (JPG, PNG, GIF - Max 2MB)
                </small>
              </div>
            </div>
            
            <div class="form-actions">
              <button type="button" class="btn-secondary" @click="closeAddUserModal">Cancel</button>
              <button type="submit" class="btn-primary" :disabled="isSubmitting">
                <span v-if="isSubmitting">
                  <i class="fa-solid fa-spinner fa-spin"></i> Creating User...
                </span>
                <span v-else">
                  <i class="fa-solid fa-user-plus"></i> Add User
                </span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit User Modal -->
    <div v-if="showEditUserModal" class="modal-overlay" @click="closeEditUserModal">
      <div class="modal-content" @click.stop ref="editUserModalRef">
        <div class="modal-header">
          <h3>Edit User: {{ editingUser.name }}</h3>
          <button class="close-btn" @click="closeEditUserModal">&times;</button>
        </div>
        <div class="modal-body">
          <form @submit.prevent="updateUser" class="user-form">
            <div class="form-row">
              <div class="form-group">
                <label for="editName">Full Name</label>
                <input 
                  type="text" 
                  id="editName" 
                  v-model="editingUser.name" 
                  required 
                  class="form-control"
                  placeholder="Enter full name"
                />
              </div>
              
              <div class="form-group">
                <label for="editEmail">Email</label>
                <input 
                  type="email" 
                  id="editEmail" 
                  v-model="editingUser.email" 
                  required 
                  class="form-control"
                  placeholder="Enter email address"
                />
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="editPhone">Phone</label>
                <input 
                  type="tel" 
                  id="editPhone" 
                  v-model="editingUser.phone" 
                  class="form-control"
                  placeholder="Enter phone number"
                />
              </div>
              
              <div class="form-group">
                <label for="editRole">Role</label>
                <select id="editRole" v-model="editingUser.role" required class="form-control">
                  <option value="user">User</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="editStatus">Status</label>
                <select id="editStatus" v-model="editingUser.status" required class="form-control">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                  <option value="suspended">Suspended</option>
                </select>
              </div>
              
              <div class="form-group">
                <label for="editPassword">New Password (Optional)</label>
                <input 
                  type="password" 
                  id="editPassword" 
                  v-model="editingUser.newPassword" 
                  class="form-control"
                  placeholder="Leave blank to keep current password"
                />
              </div>
            </div>
            
            <!-- Profile Image Upload for Edit -->
            <div class="form-row">
              <div class="form-group full-width">
                <label for="editProfileImage">
                  <i class="fa-solid fa-camera me-2"></i>
                  Profile Image
                </label>
                <div class="profile-upload-container">
                  <input 
                    type="file" 
                    id="editProfileImage" 
                    @change="handleEditProfileImageUpload" 
                    accept="image/*"
                    class="form-control file-input"
                  />
                  <div class="upload-preview" v-if="editingUser.profile_image">
                    <img 
                      :src="getImagePreview(editingUser.profile_image)" 
                      alt="Preview" 
                      class="preview-image"
                    />
                    <button 
                      type="button" 
                      @click="removeEditProfileImage" 
                      class="remove-image-btn"
                      title="Remove Image"
                    >
                      <i class="fa-solid fa-times"></i>
                    </button>
                  </div>
                </div>
                <small class="form-help">
                  <i class="fa-solid fa-info-circle me-1"></i>
                  Upload new profile picture (JPG, PNG, GIF - Max 2MB)
                </small>
              </div>
            </div>
            
            <div class="form-actions">
              <button type="button" class="btn-secondary" @click="closeEditUserModal">Cancel</button>
              <button type="submit" class="btn-primary">Update User</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- View User Modal -->
    <div v-if="showViewUserModal" class="modal-overlay" @click="closeViewUserModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>User Details: {{ viewingUser.name }}</h3>
          <button class="close-btn" @click="closeViewUserModal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="user-details-view">
            <div class="user-avatar-large">
              <img 
                :src="viewingUser.avatar" 
                :alt="viewingUser.name"
                @error="handleViewUserImageError($event, viewingUser.name)"
                @load="() => console.log('View user profile image loaded successfully:', viewingUser.avatar)"
              />
            </div>
            
            <div class="user-info-grid">
              <div class="info-row">
                <span class="info-label">ID:</span>
                <span class="info-value">{{ viewingUser.id }}</span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Name:</span>
                <span class="info-value">{{ viewingUser.name }}</span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Email:</span>
                <span class="info-value">{{ viewingUser.email }}</span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Phone:</span>
                <span class="info-value">{{ viewingUser.phone || 'N/A' }}</span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Role:</span>
                <span class="info-value">
                  <span class="role-badge" :class="getRoleClass(viewingUser.role || (viewingUser.is_admin ? 'admin' : 'user'))">
                    {{ viewingUser.role || (viewingUser.is_admin ? 'Admin' : 'User') }}
                  </span>
                </span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Status:</span>
                <span class="info-value">
                  <span class="status-badge" :class="getStatusClass(viewingUser.status)">
                    {{ viewingUser.status === 'A' ? 'Active' : viewingUser.status === 'I' ? 'Inactive' : (viewingUser.status || 'Active') }}
                  </span>
                </span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Joined:</span>
                <span class="info-value">{{ formatDate(viewingUser.created_at) }}</span>
              </div>
              
              <div class="info-row">
                <span class="info-label">Last Login:</span>
                <span class="info-value">{{ viewingUser.last_login || 'Never' }}</span>
              </div>
              
              <!-- Balance Information -->
              <div class="info-row">
                <span class="info-label">Total Balance:</span>
                <span class="info-value balance-value">₹{{ viewingUser.total_balance || '0.00' }}</span>
              </div>
              
              <!-- Bank Details Section -->
              <div class="bank-details-section">
                <h4 class="section-title">🏦 Bank Details</h4>
                
                <div class="info-row">
                  <span class="info-label">Bank Name:</span>
                  <span class="info-value">{{ viewingUser.bank_name || 'Not provided' }}</span>
                </div>
                
                <div class="info-row">
                  <span class="info-label">Account Number:</span>
                  <span class="info-value">{{ viewingUser.account_no || 'Not provided' }}</span>
                </div>
                
                <div class="info-row">
                  <span class="info-label">IFSC Code:</span>
                  <span class="info-value">{{ viewingUser.ifsc_code || 'Not provided' }}</span>
                </div>
              </div>
              
              <!-- KYC Details Section -->
              <div class="kyc-details-section">
                <h4 class="section-title">📋 KYC Details</h4>

                <div class="info-row">
                  <span class="info-label">KYC Status:</span>
                  <span class="info-value">
                    <span
                      class="status-badge"
                      :style="{
                        background: viewingUser.kyc_status === 'approved' ? '#dcfce7' : viewingUser.kyc_status === 'rejected' ? '#fee2e2' : '#fef3c7',
                        color: viewingUser.kyc_status === 'approved' ? '#15803d' : viewingUser.kyc_status === 'rejected' ? '#b91c1c' : '#b45309',
                        padding: '3px 10px',
                        borderRadius: '999px',
                        fontSize: '12px',
                        fontWeight: '700',
                        textTransform: 'uppercase'
                      }"
                    >
                      {{ viewingUser.kyc_status || 'not_submitted' }}
                    </span>
                  </span>
                </div>

                <div v-if="!viewingUser.is_admin && viewingUser.kyc_status === 'pending'" style="display:flex; gap:10px; margin: 10px 0 12px;">
                  <button
                    type="button"
                    @click="updateUserKycStatus('approved')"
                    :disabled="isUpdatingKyc"
                    style="flex:1; padding:8px 14px; border-radius:8px; border:none; background:#059669; color:#fff; font-weight:600; font-size:13px; cursor:pointer;"
                  >
                    ✓ Approve KYC
                  </button>
                  <button
                    type="button"
                    @click="updateUserKycStatus('rejected')"
                    :disabled="isUpdatingKyc"
                    style="flex:1; padding:8px 14px; border-radius:8px; border:none; background:#dc2626; color:#fff; font-weight:600; font-size:13px; cursor:pointer;"
                  >
                    ✕ Reject KYC
                  </button>
                </div>
                <div
                  v-else-if="!viewingUser.is_admin && viewingUser.kyc_status === 'approved'"
                  style="margin: 10px 0 12px; padding: 9px 12px; border-radius: 8px; background: #dcfce7; color: #15803d; font-size: 12.5px; font-weight: 600;"
                >
                  ✓ KYC Verified &amp; Approved — User can trade now.
                </div>
                <div
                  v-else-if="!viewingUser.is_admin && viewingUser.kyc_status === 'rejected'"
                  style="margin: 10px 0 12px; padding: 9px 12px; border-radius: 8px; background: #fee2e2; color: #b91c1c; font-size: 12.5px; font-weight: 600;"
                >
                  ✕ KYC Rejected — Waiting for user to re-submit documents.
                  <span v-if="viewingUser.kyc_reject_reason" style="display:block; font-weight:500; margin-top:3px;">
                    Reason: {{ viewingUser.kyc_reject_reason }}
                  </span>
                </div>
                
                <div class="info-row">
                  <span class="info-label">Aadhar Number:</span>
                  <span class="info-value kyc-value">
                    {{ viewingUser.aadhar_number ? formatAadhar(viewingUser.aadhar_number) : 'Not provided' }}
                  </span>
                </div>
                
                <div class="info-row">
                  <span class="info-label">PAN Card Number:</span>
                  <span class="info-value kyc-value">
                    {{ viewingUser.pan_number || 'Not provided' }}
                  </span>
                </div>
                
                <div class="info-row address-row">
                  <span class="info-label">Address:</span>
                  <span class="info-value address-value">
                    {{ viewingUser.address || 'Not provided' }}
                  </span>
                </div>

                <!-- KYC Document Images -->
                <div class="kyc-images-section">
                  <h5 class="sub-section-title">📸 Document Images</h5>
                  

                  
                  <div class="kyc-image-grid">
                    <!-- Aadhar Front Image -->
                    <div class="kyc-image-item" v-if="viewingUser.aadhar_front_image">
                      <div class="image-label">Aadhar Front</div>
                      <div class="image-container">
                        <img 
                          :src="getImageUrl(viewingUser.aadhar_front_image)" 
                          alt="Aadhar Front" 
                          class="kyc-document-image"
                          @click="viewImage(viewingUser.aadhar_front_image, 'Aadhar Front')"
                        />
                      </div>
                    </div>
                    
                    <!-- Aadhar Back Image -->
                    <div class="kyc-image-item" v-if="viewingUser.aadhar_back_image">
                      <div class="image-label">Aadhar Back</div>
                      <div class="image-container">
                        <img 
                          :src="getImageUrl(viewingUser.aadhar_back_image)" 
                          alt="Aadhar Back" 
                          class="kyc-document-image"
                          @click="viewImage(viewingUser.aadhar_back_image, 'Aadhar Back')"
                        />
                      </div>
                    </div>
                    
                    <!-- PAN Card Image -->
                    <div class="kyc-image-item" v-if="viewingUser.pan_card_image">
                      <div class="image-label">PAN Card</div>
                      <div class="image-container">
                        <img 
                          :src="getImageUrl(viewingUser.pan_card_image)" 
                          alt="PAN Card" 
                          class="kyc-document-image"
                          @click="viewImage(viewingUser.pan_card_image, 'PAN Card')"
                        />
                      </div>
                    </div>
                  </div>
                  
                  <div class="no-images-message" v-if="!viewingUser.aadhar_front_image && !viewingUser.aadhar_back_image && !viewingUser.pan_card_image">
                    <i class="bi bi-image text-muted"></i>
                    <span class="text-muted">No KYC document images uploaded yet</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <div class="modal-actions">
            <button class="btn-secondary" @click="closeViewUserModal">Close</button>
            <button class="btn-primary" @click="editUserFromView">Edit User</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import AdminMobileNav from '../../components/AdminMobileNav.vue';

const router = useRouter()

// Reactive Data
const showAddUserModal = ref(false)
const showEditUserModal = ref(false)
const showViewUserModal = ref(false)
const isViewingUser = ref(false)
const searchQuery = ref('')
const statusFilter = ref('all')
const roleFilter = ref('all')
const currentPage = ref(1)
const usersPerPage = ref(50)
const isSubmitting = ref(false) // Add loading state

// New User Form Data
const newUser = ref({
  name: '',
  email: '',
  phone: '',
  role: 'user',
  status: 'active',
  password: '',
  confirmPassword: '',
  profile_image: null
})

// Editing User Data
const editingUser = ref({
  id: null,
  name: '',
  email: '',
  phone: '',
  role: 'user',
  status: 'active',
  newPassword: ''
})

// Viewing User Data
const viewingUser = ref({})

// Live Users Data
const users = ref([])
const loading = ref(false)
const error = ref(null)

// API Base URL
const API_BASE = `${window.location.origin}/api`

// Fetch Users from Backend
const fetchUsers = async () => {
  try {
    loading.value = true
    error.value = null
    
    const token = localStorage.getItem('access_token')
    if (!token) {
      throw new Error('No access token found. Please login again.')
    }
    
    const response = await fetch(`${API_BASE}/users`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    
    if (response.status === 401) {
      throw new Error('Authentication failed. Please login again.')
    }
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`)
    }
    
    const data = await response.json()
    
    if (data.success && data.data) {
      console.log('Raw user data:', data.data)
      console.log('First user profile_image example:', data.data[0]?.profile_image)
      
      users.value = data.data.map(user => {
        console.log(`Processing user: ${user.name}`)
        console.log(`User ${user.name} raw profile_image:`, user.profile_image)
        console.log(`User ${user.name} profile_image type:`, typeof user.profile_image)
        
        const avatarUrl = getProfileImageUrl(user.profile_image)
        console.log(`User ${user.name} final avatar URL:`, avatarUrl)
        
        return {
          id: user.id,
          name: user.name || 'Unknown User',
          email: user.email,
          phone: user.phone || null,
          role: user.is_admin ? 'admin' : 'user',
          status: mapUserStatus(user.status) || 'active',
          avatar: avatarUrl,
          created_at: user.created_at,
          last_login: user.last_login_at || null, // Use real last_login_at data
          total_balance: 0 // Field doesn't exist in database
        }
      })
    } else {
      throw new Error(data.message || 'Failed to fetch users')
    }
    
  } catch (err) {
    console.error('Error fetching users:', err)
    error.value = err.message
    
    // Fallback to sample data if API fails
    if (users.value.length === 0) {
      users.value = [
        {
          id: 1,
          name: 'Kamlesh Patel',
          email: 'kamlesh@example.com',
          phone: '+91 98765 43210',
          role: 'admin',
          status: 'active',
          avatar: '/build/assets/tableprofileimg-DaN7tIxX.png',
          created_at: '2024-01-01T10:00:00Z',
          last_login: '2024-01-15T14:30:00Z',
          total_balance: 50000
        }
      ]
    }
  } finally {
    loading.value = false
  }
}

// Computed Properties
const filteredUsers = computed(() => {
  let filtered = users.value

  // Search filter
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(user => 
      user.name.toLowerCase().includes(query) ||
      user.email.toLowerCase().includes(query) ||
      (user.phone && user.phone.includes(query))
    )
  }

  // Status filter
  if (statusFilter.value !== 'all') {
    filtered = filtered.filter(user => user.status === statusFilter.value)
  }

  // Role filter
  if (roleFilter.value !== 'all') {
    filtered = filtered.filter(user => user.role === roleFilter.value)
  }

  return filtered
})

const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * usersPerPage.value
  const end = start + usersPerPage.value
  return filteredUsers.value.slice(start, end)
})

const totalPages = computed(() => {
  return Math.ceil(filteredUsers.value.length / usersPerPage.value)
})

const totalUsers = computed(() => users.value.length)
const activeUsers = computed(() => users.value.filter(user => user.status === 'active').length)
const adminUsers = computed(() => users.value.filter(user => user.role === 'admin').length)
const newUsersThisMonth = computed(() => {
  const thisMonth = new Date().getMonth()
  const thisYear = new Date().getFullYear()
  return users.value.filter(user => {
    const userDate = new Date(user.created_at)
    return userDate.getMonth() === thisMonth && userDate.getFullYear() === thisYear
  }).length
})

// Methods
const closeAddUserModal = () => {
  showAddUserModal.value = false
  resetNewUserForm()
}

const closeEditUserModal = () => {
  showEditUserModal.value = false
  resetEditingUserForm()
}

const closeViewUserModal = () => {
  showViewUserModal.value = false
  viewingUser.value = {}
}

const resetNewUserForm = () => {
  newUser.value = {
    name: '',
    email: '',
    phone: '',
    role: 'user',
    status: 'active',
    password: '',
    confirmPassword: '',
    profile_image: null
  }
}

const resetEditingUserForm = () => {
  editingUser.value = {
    id: null,
    name: '',
    email: '',
    phone: '',
    role: 'user',
    status: 'active',
    newPassword: ''
  }
}

// Handle profile image upload for new user
const handleProfileImageUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Validate file type
  if (!file.type.startsWith('image/')) {
    alert('Please select a valid image file')
    event.target.value = ''
    return
  }

  // Agar file size 2MB se bada hai, to compress karo
  if (file.size > 2 * 1024 * 1024) {
    try {
      const compressedFile = await compressImage(file, 0.7) // 0.7 quality
      newUser.value.profile_image = compressedFile
    } catch (err) {
      console.error('Image compression failed:', err)
      alert('Unable to compress image')
      event.target.value = ''
    }
  } else {
    newUser.value.profile_image = file
  }
}


const compressImage = (file, quality = 0.8, maxWidth = 1024, maxHeight = 1024) => {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.readAsDataURL(file)

    reader.onload = (event) => {
      const img = new Image()
      img.src = event.target.result

      img.onload = () => {
        const canvas = document.createElement('canvas')
        let width = img.width
        let height = img.height

        // Resize agar image bahut bada hai
        if (width > maxWidth || height > maxHeight) {
          if (width > height) {
            height = Math.round((height *= maxWidth / width))
            width = maxWidth
          } else {
            width = Math.round((width *= maxHeight / height))
            height = maxHeight
          }
        }

        canvas.width = width
        canvas.height = height
        const ctx = canvas.getContext('2d')
        ctx.drawImage(img, 0, 0, width, height)

        canvas.toBlob(
          (blob) => {
            if (!blob) {
              reject(new Error('Compression failed'))
              return
            }

            // Agar abhi bhi 2MB se bada hai to quality aur kam kar ke try karo
            if (blob.size > 2 * 1024 * 1024 && quality > 0.1) {
              resolve(compressImage(file, quality - 0.1)) 
            } else {
              const compressedFile = new File([blob], file.name, { type: file.type })
              resolve(compressedFile)
            }
          },
          file.type,
          quality
        )
      }

      img.onerror = () => reject(new Error('Invalid image'))
    }

    reader.onerror = (err) => reject(err)
  })
}

// Handle profile image upload for edit user
const handleEditProfileImageUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Validate file type
  if (!file.type.startsWith('image/')) {
    alert('Please select a valid image file')
    event.target.value = ''
    return
  }

  // Agar file size 2MB se bada hai, to compress karo
  if (file.size > 2 * 1024 * 1024) {
    try {
      const compressedFile = await compressImage(file, 0.7) // quality 0.7
      editingUser.value.profile_image = compressedFile
    } catch (err) {
      console.error('Image compression failed:', err)
      alert('Unable to compress image')
      event.target.value = ''
    }
  } else {
    editingUser.value.profile_image = file
  }
}

// Remove profile image from new user form
const removeProfileImage = () => {
  newUser.value.profile_image = null
  document.getElementById('profile_image').value = ''
}

// Remove profile image from edit user form
const removeEditProfileImage = () => {
  editingUser.value.profile_image = null
  document.getElementById('editProfileImage').value = ''
}

// Get image preview URL
const getImagePreview = (file) => {
  if (!file) return ''
  if (typeof file === 'string') return file
  return URL.createObjectURL(file)
}

// Get proper profile image URL
const getProfileImageUrl = (profileImagePath) => {
  console.log('getProfileImageUrl called with:', profileImagePath)
  
      if (!profileImagePath) {
      console.log('No profile image path, returning default')
      return '/build/assets/tableprofileimg-DaN7tIxX.png'
    }
  
  if (profileImagePath.startsWith('http')) {
    console.log('Profile image is already a full URL:', profileImagePath)
    return profileImagePath
  }
  
  const fullUrl = `${window.location.origin}/storage/${profileImagePath}`
  console.log('Constructed full URL:', fullUrl)
  return fullUrl
}

// Handle profile image error (fallback to initials)
const handleProfileImageError = (event, userName) => {
  console.log(`Profile image failed to load for ${userName}, creating initials fallback`)
  console.log('Failed image src:', event.target.src)
  
  event.target.style.display = 'none'
  // Create initials fallback
  const initials = userName.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 3)
  const fallbackDiv = document.createElement('div')
  fallbackDiv.className = 'profile-initials-fallback'
  fallbackDiv.textContent = initials
  fallbackDiv.style.cssText = `
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00ff80, #00cc66);
    color: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 14px;
    border: 3px solid #00ff80;
  `
  event.target.parentNode.appendChild(fallbackDiv)
}

// Handle view user profile image error
const handleViewUserImageError = (event, userName) => {
  console.log(`View user profile image failed to load for ${userName}, creating initials fallback`)
  console.log('Failed image src:', event.target.src)
  
  event.target.style.display = 'none'
  // Create initials fallback for large avatar
  const initials = userName.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 3)
  const fallbackDiv = document.createElement('div')
  fallbackDiv.className = 'profile-initials-fallback-large'
  fallbackDiv.textContent = initials
  fallbackDiv.style.cssText = `
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00ff80, #00cc66);
    color: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 36px;
    border: 4px solid #00ff80;
    box-shadow: 0 4px 20px rgba(0, 255, 128, 0.3);
  `
  event.target.parentNode.appendChild(fallbackDiv)
}

// Add New User to Backend
const addNewUser = async () => {
  try {
    // Validate password confirmation
    if (newUser.value.password !== newUser.value.confirmPassword) {
      alert('Password and Confirm Password do not match!')
      return
    }
    
    // Validate password length
    if (newUser.value.password.length < 6) {
      alert('Password must be at least 6 characters long!')
      return
    }
    
    // Validate required fields
    if (!newUser.value.name || !newUser.value.email || !newUser.value.phone || 
        !newUser.value.role || !newUser.value.status) {
      alert('Please fill in all required fields!')
      return
    }
    
    isSubmitting.value = true
    
    const token = localStorage.getItem('access_token')
    if (!token) {
      throw new Error('No access token found. Please login again.')
    }

    // Create FormData for file upload
    const formData = new FormData()
    formData.append('name', newUser.value.name)
    formData.append('email', newUser.value.email)
    formData.append('phone', newUser.value.phone)
    formData.append('password', newUser.value.password)
    formData.append('password_confirmation', newUser.value.confirmPassword)
    formData.append('is_admin', newUser.value.role === 'admin' ? 1 : 0)
    formData.append('status', mapStatusToDb(newUser.value.status))
    
    // Add profile image if selected
    if (newUser.value.profile_image) {
      formData.append('profile_image', newUser.value.profile_image)
    }

    const response = await fetch(`${API_BASE}/users`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
        // Note: Don't set Content-Type for FormData, let browser set it
      },
      body: formData
    })

    if (response.status === 401) {
      throw new Error('Authentication failed. Please login again.')
    }

    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Failed to create user')
    }

    const data = await response.json()
    
    if (data.success && data.data) {
      // Add new user to the local list
      const newUserData = {
        id: data.data.id,
        name: data.data.name || 'Unknown User',
        email: data.data.email,
        phone: data.data.phone || null,
        role: data.data.is_admin ? 'admin' : 'user',
        status: mapUserStatus(data.data.status) || 'active',
        avatar: getProfileImageUrl(data.data.profile_image),
        created_at: data.data.created_at,
        last_login: null, // New user hasn't logged in yet
        total_balance: 0
      }
      
      users.value.unshift(newUserData) // Add to beginning of list
      
      closeAddUserModal()
      alert('User created successfully!')
    } else {
      throw new Error(data.message || 'Failed to create user')
    }
    
  } catch (error) {
    console.error('Error creating user:', error)
    alert(`Error creating user: ${error.message}`)
  } finally {
    isSubmitting.value = false
  }
}

const isUpdatingKyc = ref(false)

const updateUserKycStatus = async (kycStatus) => {
  if (!viewingUser.value?.id) return
  let rejectReason = null
  if (kycStatus === 'rejected') {
    rejectReason = window.prompt('Enter rejection reason (optional):', 'Documents not clear / invalid')
    if (rejectReason === null) return
  }
  isUpdatingKyc.value = true
  try {
    const token = localStorage.getItem('access_token')
    const response = await fetch(`${API_BASE}/users/${viewingUser.value.id}/kyc-status`, {
      method: 'PATCH',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        kyc_status: kycStatus,
        reject_reason: rejectReason
      })
    })
    const data = await response.json()
    if (!response.ok || !data?.success) {
      throw new Error(data?.message || 'Failed to update KYC status')
    }
    viewingUser.value.kyc_status = kycStatus
    viewingUser.value.kyc_reject_reason = rejectReason
    const idx = users.value.findIndex(u => u.id === viewingUser.value.id)
    if (idx !== -1) users.value[idx].kyc_status = kycStatus
    alert(`KYC ${kycStatus} successfully!`)
  } catch (err) {
    alert(err?.message || 'Failed to update KYC status')
  } finally {
    isUpdatingKyc.value = false
  }
}

const viewUser = async (user) => {
  isViewingUser.value = true
  try {
    // Fetch fresh user data including balance and bank details
    const token = localStorage.getItem('access_token')
    if (!token) {
      throw new Error('No access token found. Please login again.')
    }

    const response = await fetch(`${API_BASE}/users/${user.id}`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    })

    if (!response.ok) {
      throw new Error('Failed to fetch user details')
    }

    const result = await response.json()
    
    if (result.success && result.data) {
      // Ensure the user data has the avatar property for profile image display
      viewingUser.value = {
        ...result.data,
        avatar: getProfileImageUrl(result.data.profile_image)
      }
      console.log('Viewing user data:', viewingUser.value)
      console.log('Profile image path:', result.data.profile_image)
      console.log('Avatar URL:', viewingUser.value.avatar)
      showViewUserModal.value = true
    } else {
      throw new Error(result.message || 'Failed to fetch user details')
    }
  } catch (error) {
    console.error('Error fetching user details:', error)
    alert(`Error fetching user details: ${error.message}`)
    
    // Fallback to existing user data
    viewingUser.value = user
    showViewUserModal.value = true
  } finally {
    isViewingUser.value = false
  }
}

const editUser = (user) => {
  editingUser.value = {
    id: user.id,
    name: user.name,
    email: user.email,
    phone: user.phone,
    role: user.role,
    status: user.status,
    newPassword: ''
  }
  showEditUserModal.value = true
}

const editUserFromView = () => {
  editingUser.value = {
    id: viewingUser.value.id,
    name: viewingUser.value.name,
    email: viewingUser.value.email,
    phone: viewingUser.value.phone,
    role: viewingUser.value.role,
    status: viewingUser.value.status,
    newPassword: ''
  }
  showEditUserModal.value = true
}

// Update User Status in Backend
const toggleUserStatus = async (user, newStatus) => {
  try {
    const token = localStorage.getItem('access_token')
    if (!token) {
      throw new Error('No access token found. Please login again.')
    }

    // Map frontend status to database status
    const statusMap = {
      'active': 'A',
      'inactive': 'I',
      'suspended': 'D'
    }
    
    const dbStatus = statusMap[newStatus] || 'A'

    const response = await fetch(`${API_BASE}/users/${user.id}/status`, {
      method: 'PATCH',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({ status: dbStatus })
    })

    if (response.status === 401) {
      throw new Error('Authentication failed. Please login again.')
    }

    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Failed to update user status')
    }

    const data = await response.json()
    
    if (data.success) {
      user.status = newStatus
      const action = newStatus === 'suspended' ? 'suspended' : 'activated'
      alert(`User ${user.name} has been ${action}!`)
    } else {
      throw new Error(data.message || 'Failed to update user status')
    }
    
  } catch (error) {
    console.error('Error updating user status:', error)
    alert(`Error updating user status: ${error.message}`)
  }
}

// Update User in Backend
const updateUser = async () => {
  try {
    const token = localStorage.getItem('access_token')
    if (!token) {
      throw new Error('No access token found. Please login again.')
    }

    const userData = {
      name: editingUser.value.name,
      email: editingUser.value.email,
      phone: editingUser.value.phone,
      is_admin: editingUser.value.role === 'admin' ? 1 : 0,
      status: mapStatusToDb(editingUser.value.status) // Add status field
    }

    // Add password if provided
    if (editingUser.value.newPassword) {
      userData.password = editingUser.value.newPassword
      userData.password_confirmation = editingUser.value.newPassword
    }

    const response = await fetch(`${API_BASE}/users/${editingUser.value.id}`, {
      method: 'PUT',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(userData)
    })

    if (response.status === 401) {
      throw new Error('Authentication failed. Please login again.')
    }

    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Failed to update user')
    }

    const data = await response.json()
    
    if (data.success && data.data) {
      // Update user in the local list
      const userIndex = users.value.findIndex(u => u.id === editingUser.value.id)
      if (userIndex !== -1) {
        users.value[userIndex] = {
          ...users.value[userIndex],
          name: data.data.name,
          email: data.data.email,
          phone: data.data.phone,
          role: data.data.is_admin ? 'admin' : 'user',
          status: mapUserStatus(data.data.status) // Map database status to frontend
        }
      }
      
      closeEditUserModal()
      alert('User updated successfully!')
    } else {
      throw new Error(data.message || 'Failed to update user')
    }
    
  } catch (error) {
    console.error('Error updating user:', error)
    alert(`Error updating user: ${error.message}`)
  }
}

// Delete User from Backend
const deleteUser = async (user) => {
  try {
    if (confirm(`Are you sure you want to delete user: ${user.name}?`)) {
      const token = localStorage.getItem('access_token')
      if (!token) {
        throw new Error('No access token found')
      }

      const response = await fetch(`${API_BASE}/users/${user.id}`, {
        method: 'DELETE',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })

      if (response.status === 401) {
        throw new Error('Authentication failed. Please login again.')
      }

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Failed to delete user')
      }

      const data = await response.json()
      
      if (data.success) {
        const index = users.value.findIndex(u => u.id === user.id)
        if (index > -1) {
          users.value.splice(index, 1)
          alert('User deleted successfully!')
          
          // Reset to first page if current page is empty
          if (paginatedUsers.value.length === 0 && currentPage.value > 1) {
            currentPage.value--
          }
        }
      } else {
        throw new Error(data.message || 'Failed to delete user')
      }
    }
  } catch (error) {
    console.error('Error deleting user:', error)
    alert(`Error deleting user: ${error.message}`)
  }
}

const resetFilters = () => {
  searchQuery.value = ''
  statusFilter.value = 'all'
  roleFilter.value = 'all'
  currentPage.value = 1
}

const exportUsers = () => {
  const csvContent = '\uFEFF' + generateCSV()
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `goodtrade_users_${new Date().toISOString().slice(0, 10)}.csv`
  a.click()
  window.URL.revokeObjectURL(url)
}

const exportUsersPDF = () => {
  const rows = filteredUsers.value.map(user => `
    <tr>
      <td>#${user.id}</td>
      <td>${user.name || '—'}</td>
      <td>${user.email || '—'}</td>
      <td>${user.phone || 'N/A'}</td>
      <td style="text-transform:uppercase">${user.role || 'user'}</td>
      <td style="text-transform:uppercase">${user.status || 'active'}</td>
      <td>${formatDate(user.created_at)}</td>
    </tr>
  `).join('')

  const generatedAt = new Date().toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' })
  const win = window.open('', '_blank', 'width=1024,height=720')
  if (!win) {
    alert('Please allow popups to export PDF.')
    return
  }

  win.document.write(`
    <!doctype html>
    <html>
      <head>
        <title>Good Trade Users Report</title>
        <style>
          body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; padding: 28px; color: #0f172a; }
          h1 { margin: 0 0 4px; font-size: 22px; }
          .meta { color: #64748b; font-size: 12px; margin-bottom: 18px; }
          table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
          th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
          th { background: #0f172a; color: #ffffff; font-weight: 600; }
          tr:nth-child(even) { background: #f8fafc; }
        </style>
      </head>
      <body>
        <h1>Good Trade — Users Report</h1>
        <div class="meta">Total Users: ${filteredUsers.value.length} &nbsp;|&nbsp; Generated (IST): ${generatedAt}</div>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Role</th>
              <th>Status</th>
              <th>Joined Date</th>
            </tr>
          </thead>
          <tbody>${rows}</tbody>
        </table>
      </body>
    </html>
  `)
  win.document.close()
  win.focus()
  setTimeout(() => win.print(), 250)
}

const generateCSV = () => {
  const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`
  const headers = ['ID', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Joined Date']
  const rows = filteredUsers.value.map(user => [
    user.id,
    user.name,
    user.email,
    user.phone || 'N/A',
    user.role,
    user.status,
    formatDate(user.created_at)
  ])
  
  return [headers, ...rows].map(row => row.map(esc).join(',')).join('\n')
}

const getRoleClass = (role) => {
  return role === 'admin' ? 'role-admin' : 'role-user'
}

const getStatusClass = (status) => {
  const statusClasses = {
    active: 'status-active',
    inactive: 'status-inactive',
    suspended: 'status-suspended'
  }
  return statusClasses[status] || 'status-active'
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  return new Date(dateString).toLocaleDateString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  })
}

const formatAadhar = (aadharNumber) => {
  if (!aadharNumber) return 'Not provided'
  // Format as XXXX XXXX XXXX for better readability
  return aadharNumber.replace(/(\d{4})(\d{4})(\d{4})/, '$1 $2 $3')
}

// Get image URL for display
const getImageUrl = (imagePath) => {
  if (!imagePath) return '';
  if (imagePath.startsWith('http')) return imagePath;
  return `${window.location.origin}/storage/${imagePath}`;
}

// View image in full size
const viewImage = (imagePath, title) => {
  const imageUrl = getImageUrl(imagePath);
  if (imageUrl) {
    // Create a modal to show the image in full size
    const modal = document.createElement('div');
    modal.className = 'image-view-modal';
    modal.innerHTML = `
      <div class="image-view-overlay" onclick="this.parentElement.remove()">
        <div class="image-view-content" onclick="event.stopPropagation()">
          <div class="image-view-header">
            <h4>${title}</h4>
            <button class="close-btn" onclick="this.closest('.image-view-modal').remove()">&times;</button>
          </div>
          <div class="image-view-body">
            <img src="${imageUrl}" alt="${title}" class="full-size-image" />
          </div>
          <div class="image-view-footer">
            <a href="${imageUrl}" download="${title}.jpg" class="btn-download">
              <i class="bi bi-download"></i> Download
            </a>
          </div>
        </div>
      </div>
    `;
    
    // Add styles
    const style = document.createElement('style');
    style.textContent = `
      .image-view-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 9999;
      }
      .image-view-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
      }
      .image-view-content {
        background: #ffffff;
        border-radius: 12px;
        max-width: 90vw;
        max-height: 90vh;
        overflow: hidden;
        border: 1px solid rgba(63, 91, 217, 0.3);
      }
      .image-view-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
      }
      .image-view-header h4 {
        margin: 0;
        color: #059669;
      }
      .close-btn {
        background: none;
        border: none;
        color: #1d2438;
        font-size: 24px;
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: background 0.3s;
      }
      .close-btn:hover {
        background: #ffffff;
      }
      .image-view-body {
        padding: 20px;
        text-align: center;
      }
      .full-size-image {
        max-width: 100%;
        max-height: 60vh;
        object-fit: contain;
        border-radius: 8px;
      }
      .image-view-footer {
        padding: 16px 20px;
        border-top: 1px solid rgba(15, 23, 42, 0.08);
        text-align: center;
      }
      .btn-download {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #3f5bd9, #00cc66);
        color: #000;
        text-decoration: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
      }
      .btn-download:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
        color: #000;
      }
    `;
    
    document.head.appendChild(style);
    document.body.appendChild(modal);
  }
}

// Map frontend status to database status
const mapStatusToDb = (frontendStatus) => {
  const statusMap = {
    'active': 'A',
    'inactive': 'I',
    'suspended': 'D'
  }
  return statusMap[frontendStatus] || 'A'
}

// Map database status to frontend status
const mapUserStatus = (dbStatus) => {
  const statusMap = {
    'A': 'active',
    'I': 'inactive',
    'D': 'suspended'
  }
  return statusMap[dbStatus] || 'active'
}

// Watch for filter changes to reset pagination
watch([searchQuery, statusFilter, roleFilter], () => {
  currentPage.value = 1
})

// ESC Key Handler
const handleEscKey = (event) => {
  if (event.key === 'Escape') {
    if (showAddUserModal.value) {
      closeAddUserModal()
    } else if (showEditUserModal.value) {
      closeEditUserModal()
    } else if (showViewUserModal.value) {
      closeViewUserModal()
    }
  }
}

// Add ESC key event listener
onMounted(() => {
  document.addEventListener('keydown', handleEscKey)
  fetchUsers()
})

// Remove event listener on component unmount
onUnmounted(() => {
  document.removeEventListener('keydown', handleEscKey)
})

// Click Outside Handler
const handleClickOutside = (event, modalRef) => {
  if (modalRef && !modalRef.contains(event.target)) {
    if (showAddUserModal.value) {
      closeAddUserModal()
    } else if (showEditUserModal.value) {
      closeEditUserModal()
    } else if (showViewUserModal.value) {
      closeViewUserModal()
    }
  }
}
</script>

<style scoped>
.user-management-screen {
  padding: 24px;
  max-width: 1400px;
  margin: 0 auto;
  min-height: 100vh;
  background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
  color: #1d2438;
}

/* Page Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
  padding: 24px;
  background: #ffffff;
  border-radius: 16px;
  border: 1px solid rgba(63, 91, 217, 0.2);
}

.header-content h1 {
  font-size: 2.5rem;
  font-weight: bold;
  color: #059669;
  margin: 0 0 8px 0;
}

.header-content p {
  font-size: 1.1rem;
  color: #a1a1a1;
  margin: 0;
}

.btn-primary {
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
  border: none;
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
}

/* Search and Filters */
.search-filters {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  gap: 20px;
  flex-wrap: wrap;
}

.search-box {
  position: relative;
  flex: 1;
  min-width: 300px;
}

.search-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #a1a1a1;
  font-size: 1.1rem;
}

.search-input {
  width: 100%;
  padding: 12px 16px 12px 48px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  background: #ffffff;
  color: #1d2438;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.search-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.1);
}

.search-input::placeholder {
  color: #666;
}

.filter-options {
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}

.filter-select {
  padding: 10px 16px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 6px;
  background: #ffffff;
  color: #1d2438;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
}

.filter-select:focus {
  outline: none;
  border-color: #059669;
}

.btn-secondary {
  background: #ffffff;
  color: #1d2438;
  border: 1px solid rgba(15, 23, 42, 0.08);
  padding: 10px 16px;
  border-radius: 6px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
}

.btn-secondary:hover {
  background: #ffffff;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 32px;
}

.stat-card {
  background: #ffffff;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-4px);
  border-color: rgba(63, 91, 217, 0.3);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
}

.stat-icon {
  font-size: 2rem;
  width: 60px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(63, 91, 217, 0.1);
  border-radius: 50%;
  border: 2px solid rgba(63, 91, 217, 0.3);
}

.stat-content h3 {
  margin: 0 0 4px 0;
  font-size: 2rem;
  font-weight: bold;
  color: #059669;
}

.stat-content p {
  margin: 0;
  color: #a1a1a1;
  font-size: 0.9rem;
}

/* Users Container */
.users-container {
  background: #ffffff;
  border-radius: 16px;
  padding: 24px;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.table-header h3 {
  margin: 0;
  color: #e0e0e0;
  font-size: 1.3rem;
}

.btn-export {
  background: rgba(0, 191, 255, 0.2);
  color: #00bfff;
  border: 1px solid rgba(0, 191, 255, 0.3);
  padding: 8px 16px;
  border-radius: 6px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
}

.btn-export:hover {
  background: rgba(0, 191, 255, 0.3);
  border-color: rgba(0, 191, 255, 0.5);
}

/* No Users */
.no-users {
  text-align: center;
  padding: 60px 20px;
  color: #a1a1a1;
}

.no-users-icon {
  font-size: 4rem;
  margin-bottom: 16px;
}

.no-users h3 {
  margin: 0 0 8px 0;
  color: #e0e0e0;
}

.no-users p {
  margin: 0;
  font-size: 1.1rem;
}

/* Users Table */
.users-table {
  overflow-x: auto;
}

.table-row {
  display: grid;
  grid-template-columns: 2fr 2fr 1.5fr 1fr 1fr 1.5fr 1.5fr;
  gap: 16px;
  align-items: center;
  padding: 16px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
}

.table-row:hover {
  background: #ffffff;
}

.header-row {
  background: rgba(63, 91, 217, 0.1);
  border-radius: 8px;
  font-weight: 600;
  color: #059669;
  text-transform: uppercase;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
}

.user-row {
  border-radius: 8px;
}

.user-row:hover {
  background: #ffffff;
}

.user-inactive {
  opacity: 0.6;
}

.user-suspended {
  opacity: 0.4;
  background: rgba(255, 77, 77, 0.1);
}

/* User Info */
.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-avatar {
  width: 45px;
  height: 45px;
  border-radius: 50%;
  border: 3px solid #00ff80;
  object-fit: cover;
  transition: all 0.3s ease;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(63, 91, 217, 0.3);
}

.user-avatar:hover {
  transform: scale(1.1);
  border-color: #00cc66;
  box-shadow: 0 4px 12px rgba(63, 91, 217, 0.5);
}

.user-details h4 {
  margin: 0 0 2px 0;
  color: #e0e0e0;
  font-size: 1rem;
}

.user-id {
  margin: 0;
  color: #a1a1a1;
  font-size: 0.8rem;
}

/* Badges */
.role-badge,
.status-badge {
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
}

.role-admin {
  background: rgba(255, 215, 0, 0.2);
  color: #ffd700;
}

.role-user {
  background: rgba(0, 191, 255, 0.2);
  color: #00bfff;
}

.status-active {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
}

.status-inactive {
  background: rgba(255, 165, 0, 0.2);
  color: #ffa500;
}

.status-suspended {
  background: rgba(255, 77, 77, 0.2);
  color: #ff4d4d;
}

/* Action Buttons */
.action-buttons {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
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
  font-size: 0.9rem;
}

.btn-view {
  background: rgba(0, 191, 255, 0.2);
  color: #00bfff;
}

.btn-view:hover {
  background: rgba(0, 191, 255, 0.3);
  transform: scale(1.1);
}

.btn-edit {
  background: rgba(255, 215, 0, 0.2);
  color: #ffd700;
}

.btn-edit:hover {
  background: rgba(255, 215, 0, 0.3);
  transform: scale(1.1);
}

.btn-suspend {
  background: rgba(255, 165, 0, 0.2);
  color: #ffa500;
}

.btn-suspend:hover {
  background: rgba(255, 165, 0, 0.3);
  transform: scale(1.1);
}

.btn-activate {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
}

.btn-activate:hover {
  background: rgba(63, 91, 217, 0.3);
  transform: scale(1.1);
}

.btn-delete {
  background: rgba(255, 77, 77, 0.2);
  color: #ff4d4d;
}

.btn-delete:hover {
  background: rgba(255, 77, 77, 0.3);
  transform: scale(1.1);
}

/* Pagination */
.pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
}

.btn-page {
  background: #ffffff;
  color: #1d2438;
  border: 1px solid rgba(15, 23, 42, 0.08);
  padding: 8px 12px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 40px;
}

.btn-page:hover:not(:disabled) {
  background: #ffffff;
  border-color: rgba(15, 23, 42, 0.08);
}

.btn-page:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-info {
  color: #a1a1a1;
  font-size: 0.9rem;
  margin: 0 16px;
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: #ffffff;
  border-radius: 16px;
  width: 90%;
  max-width: 700px;
  max-height: 90vh;
  overflow-y: auto;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.modal-header h3 {
  margin: 0;
  color: #059669;
  font-size: 1.5rem;
}

.close-btn {
  background: none;
  border: none;
  color: #a1a1a1;
  font-size: 24px;
  cursor: pointer;
  padding: 0;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: all 0.3s ease;
}

.close-btn:hover {
  background: #ffffff;
  color: #1d2438;
}

.modal-body {
  padding: 24px;
}

/* Form Styles */
.user-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-group label {
  font-weight: 600;
  color: #e0e0e0;
  font-size: 0.95rem;
}

.form-control {
  padding: 12px 16px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  background: #ffffff;
  color: #1d2438;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.form-control:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.1);
}

.form-control::placeholder {
  color: #666;
}

.form-actions {
  display: flex;
  gap: 16px;
  justify-content: flex-end;
  margin-top: 8px;
}

/* Enhanced Form Styling */
.user-form .form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

.user-form .form-row:last-child {
  margin-bottom: 0;
}

.user-form .form-group.full-width {
  grid-column: 1 / -1;
}

.user-form .form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #059669;
  font-size: 0.95rem;
}

.user-form .form-control {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  background: #ffffff;
  color: #1d2438;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.user-form .form-control:focus {
  outline: none;
  border-color: #059669;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.1);
}

.user-form .form-control::placeholder {
  color: #5c6478;
}

.user-form .form-control:invalid {
  border-color: #ff4757;
}

.user-form .form-help {
  display: block;
  margin-top: 6px;
  font-size: 0.85rem;
  color: #5c6478;
  font-style: italic;
}

.user-form .file-input {
  padding: 10px;
  cursor: pointer;
}

.user-form .file-input::-webkit-file-upload-button {
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
  border: none;
  padding: 8px 16px;
  border-radius: 6px;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
  margin-right: 12px;
}

.user-form .file-input::-webkit-file-upload-button:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(63, 91, 217, 0.3);
}

.user-form .form-actions {
  display: flex;
  gap: 16px;
  justify-content: flex-end;
  margin-top: 30px;
  padding-top: 24px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
}

.user-form .btn-secondary {
  background: #ffffff;
  color: #1d2438;
  border: 1px solid rgba(15, 23, 42, 0.08);
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s ease;
}

.user-form .btn-secondary:hover {
  background: #ffffff;
  transform: translateY(-1px);
}

.user-form .btn-primary {
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
  border: none;
  padding: 12px 28px;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.user-form .btn-primary:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
}

.user-form .btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.user-form .btn-primary i {
  font-size: 0.9rem;
}

/* Responsive Form */
@media (max-width: 768px) {
  .user-form .form-row {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  
  .user-form .form-actions {
    flex-direction: column;
  }
  
  .user-form .btn-primary,
  .user-form .btn-secondary {
    width: 100%;
    justify-content: center;
  }
}

/* Responsive Design */
@media (max-width: 1200px) {
  .stats-grid {
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
  }
  
  .table-row {
    grid-template-columns: 2fr 2fr 1.5fr 1fr 1fr 1.5fr 1.2fr;
    gap: 12px;
  }
}

@media (max-width: 992px) {
  .user-management-screen {
    padding: 20px;
  }
  
  .page-header {
    padding: 20px;
    margin-bottom: 28px;
  }
  
  .header-content h1 {
    font-size: 2.2rem;
  }
  
  .search-filters {
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
  }
  
  .search-box {
    min-width: auto;
  }
  
  .filter-options {
    justify-content: center;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
  }
  
  .table-row {
    grid-template-columns: 1fr;
    gap: 8px;
    padding: 12px;
  }
  
  .header-row {
    display: none;
  }
  
  .col-user,
  .col-email,
  .col-phone,
  .col-role,
  .col-status,
  .col-joined,
  .col-actions {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  
  .col-user::before {
    content: "User: ";
    font-weight: 600;
    color: #059669;
  }
  
  .col-email::before {
    content: "Email: ";
    font-weight: 600;
    color: #059669;
  }
  
  .col-phone::before {
    content: "Phone: ";
    font-weight: 600;
    color: #059669;
  }
  
  .col-role::before {
    content: "Role: ";
    font-weight: 600;
    color: #059669;
  }
  
  .col-status::before {
    content: "Status: ";
    font-weight: 600;
    color: #059669;
  }
  
  .col-joined::before {
    content: "Joined: ";
    font-weight: 600;
    color: #059669;
  }
  
  .col-actions::before {
    content: "Actions: ";
    font-weight: 600;
    color: #059669;
  }
}

@media (max-width: 768px) {
  .user-management-screen {
    padding: 16px;
  }
  
  .page-header {
    flex-direction: column;
    gap: 16px;
    text-align: center;
    padding: 20px;
    margin-bottom: 24px;
  }
  
  .header-content h1 {
    font-size: 2rem;
  }
  
  .header-content p {
    font-size: 1rem;
  }
  
  .btn-primary {
    padding: 10px 20px;
    font-size: 0.95rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }
  
  .stat-card {
    padding: 16px;
  }
  
  .stat-icon {
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
  }
  
  .stat-content h3 {
    font-size: 1.8rem;
  }
  
  .users-container {
    padding: 20px;
  }
  
  .table-header {
    flex-direction: column;
    gap: 16px;
    text-align: center;
  }
  
  .form-row {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  
  .modal-content {
    width: 95%;
    margin: 10px;
  }
  
  .modal-header,
  .modal-body {
    padding: 18px;
  }
  
  .form-actions {
    flex-direction: column;
    gap: 12px;
  }
  
  .btn-secondary,
  .btn-primary {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 480px) {
  .user-management-screen {
    padding: 12px;
  }
  
  .page-header {
    padding: 16px;
    margin-bottom: 20px;
    border-radius: 12px;
  }
  
  .header-content h1 {
    font-size: 1.8rem;
  }
  
  .header-content p {
    font-size: 0.95rem;
  }
  
  .btn-primary {
    padding: 8px 16px;
    font-size: 0.9rem;
  }
  
  .search-filters {
    gap: 12px;
  }
  
  .filter-options {
    gap: 8px;
  }
  
  .filter-select {
    padding: 8px 12px;
    font-size: 0.85rem;
  }
  
  .btn-secondary {
    padding: 8px 12px;
    font-size: 0.85rem;
  }
  
  .stats-grid {
    gap: 10px;
  }
  
  .stat-card {
    padding: 14px;
  }
  
  .stat-icon {
    width: 45px;
    height: 45px;
    font-size: 1.3rem;
  }
  
  .stat-content h3 {
    font-size: 1.6rem;
  }
  
  .stat-content p {
    font-size: 0.85rem;
  }
  
  .users-container {
    padding: 16px;
    border-radius: 12px;
  }
  
  .table-header h3 {
    font-size: 1.2rem;
  }
  
  .btn-export {
    padding: 6px 12px;
    font-size: 0.85rem;
  }
  
  .table-row {
    padding: 10px;
    gap: 6px;
  }
  
  .user-avatar {
    width: 35px;
    height: 35px;
  }
  
  .user-details h4 {
    font-size: 0.95rem;
  }
  
  .user-id {
    font-size: 0.75rem;
  }
  
  .role-badge,
  .status-badge {
    padding: 3px 8px;
    font-size: 0.75rem;
  }
  
  .btn-action {
    width: 32px;
    height: 32px;
    font-size: 0.8rem;
  }
  
  .pagination {
    gap: 8px;
    margin-top: 20px;
    padding-top: 20px;
  }
  
  .btn-page {
    padding: 6px 10px;
    min-width: 36px;
    font-size: 0.85rem;
  }
  
  .page-info {
    font-size: 0.85rem;
    margin: 0 12px;
  }
  
  .modal-content {
    width: 98%;
    margin: 5px;
    border-radius: 12px;
  }
  
  .modal-header {
    padding: 16px;
  }
  
  .modal-header h3 {
    font-size: 1.3rem;
  }
  
  .modal-body {
    padding: 16px;
  }
  
  .user-form {
    gap: 16px;
  }
  
  .form-group {
    gap: 6px;
  }
  
  .form-group label {
    font-size: 0.9rem;
  }
  
  .form-control {
    padding: 10px 14px;
    font-size: 0.95rem;
  }
  
  .no-users {
    padding: 40px 16px;
  }
  
  .no-users-icon {
    font-size: 3rem;
    margin-bottom: 12px;
  }
  
  .no-users h3 {
    font-size: 1.2rem;
  }
  
  .no-users p {
    font-size: 1rem;
  }
}

/* Touch Device Optimizations */
@media (hover: none) and (pointer: coarse) {
  .btn-primary:hover,
  .btn-secondary:hover,
  .btn-action:hover,
  .btn-page:hover {
    transform: none;
  }
  
  .btn-primary:active,
  .btn-secondary:active,
  .btn-action:active,
  .btn-page:active {
    transform: scale(0.95);
  }
  
  .stat-card:hover {
    transform: none;
  }
  
  .stat-card:active {
    transform: scale(0.98);
  }
}

/* High DPI Displays */
@media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
  .user-avatar {
    image-rendering: -webkit-optimize-contrast;
    image-rendering: crisp-edges;
  }
}

/* Print Styles */
@media print {
  .user-management-screen {
    background: white;
    color: black;
  }
  
  .page-header,
  .search-filters,
  .stats-grid,
  .table-header,
  .col-actions,
  .pagination,
  .modal-overlay {
    display: none;
  }
  
  .table-row {
    border: 1px solid #ccc;
    break-inside: avoid;
  }
}

/* Accessibility Improvements */
@media (prefers-reduced-motion: reduce) {
  .btn-primary,
  .btn-secondary,
  .btn-action,
  .btn-page,
  .stat-card,
  .modal-content {
    transition: none;
  }
  
  .btn-primary:hover,
  .btn-secondary:hover,
  .btn-action:hover,
  .btn-page:hover,
  .stat-card:hover {
    transform: none;
  }
}

/* Dark Mode Support */
@media (prefers-color-scheme: dark) {
  .user-management-screen {
    background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
  }
}

.btn-refresh {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
  border: 1px solid rgba(63, 91, 217, 0.3);
  padding: 8px 16px;
  border-radius: 6px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
  margin-right: 12px;
}

.btn-refresh:hover:not(:disabled) {
  background: rgba(63, 91, 217, 0.3);
  border-color: rgba(63, 91, 217, 0.5);
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.fa-spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* New styles for View User Modal */
.user-details-view {
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 24px;
  padding-bottom: 24px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.user-avatar-large {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  border: 3px solid #00ff80;
  overflow: hidden;
  flex-shrink: 0;
}

/* KYC Images Section Styles */
.kyc-images-section {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
}

.sub-section-title {
  color: #059669;
  font-size: 1.1rem;
  margin-bottom: 16px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.kyc-image-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 16px;
}

.kyc-image-item {
  background: #ffffff;
  border-radius: 12px;
  padding: 16px;
  border: 1px solid rgba(63, 91, 217, 0.2);
  transition: all 0.3s ease;
}

.kyc-image-item:hover {
  border-color: rgba(63, 91, 217, 0.4);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.1);
}

.image-label {
  font-weight: 600;
  color: #059669;
  margin-bottom: 12px;
  text-align: center;
  font-size: 0.9rem;
}

.image-container {
  text-align: center;
}

.kyc-document-image {
  max-width: 100%;
  max-height: 150px;
  object-fit: cover;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  border: 2px solid rgba(15, 23, 42, 0.08);
}

.kyc-document-image:hover {
  transform: scale(1.05);
  border-color: rgba(63, 91, 217, 0.5);
  box-shadow: 0 4px 15px rgba(63, 91, 217, 0.2);
}

.no-images-message {
  text-align: center;
  padding: 40px 20px;
  color: #9ca3af;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.no-images-message i {
  font-size: 2rem;
  opacity: 0.5;
}

.user-avatar-large img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.user-info-grid {
  flex-grow: 1;
}

.info-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
  font-size: 1.1rem;
  color: #e0e0e0;
}

.info-label {
  font-weight: 600;
  color: #059669;
}

.info-value {
  font-weight: 400;
  color: #a1a1a1;
}

.password-value {
  font-family: 'Courier New', monospace;
  background: rgba(63, 91, 217, 0.1);
  padding: 4px 8px;
  border-radius: 4px;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.password-text {
  color: #059669;
  font-weight: 600;
  letter-spacing: 1px;
}

.no-password {
  color: #e11d48;
  font-style: italic;
}

.balance-value {
  font-size: 1.2rem;
  font-weight: 700;
  color: #059669 !important;
  text-shadow: 0 0 10px rgba(0, 255, 128, 0.3);
}

.bank-details-section {
  margin-top: 20px;
  padding: 20px;
  background: linear-gradient(135deg, rgba(63, 91, 217, 0.05) 0%, rgba(0, 212, 170, 0.05) 100%);
  border: 1px solid rgba(63, 91, 217, 0.2);
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(63, 91, 217, 0.1);
}

.kyc-details-section {
  margin-top: 20px;
  padding: 20px;
  background: linear-gradient(135deg, rgba(255, 165, 0, 0.05) 0%, rgba(255, 140, 0, 0.05) 100%);
  border: 1px solid rgba(255, 165, 0, 0.2);
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(255, 165, 0, 0.1);
}

.kyc-value {
  font-family: 'Courier New', monospace;
  font-weight: 600;
  letter-spacing: 1px;
  color: #ffa500 !important;
}

.address-row {
  align-items: flex-start !important;
}

.address-value {
  text-align: right;
  max-width: 300px;
  word-wrap: break-word;
  line-height: 1.4;
}

.section-title {
  color: #059669;
  font-size: 1.1rem;
  font-weight: 600;
  margin: 0 0 16px 0;
  display: flex;
  align-items: center;
  gap: 8px;
}

.modal-actions {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
}

.btn-secondary.modal-action-btn {
  background: #ffffff;
  color: #1d2438;
  border: 1px solid rgba(15, 23, 42, 0.08);
  padding: 10px 16px;
  border-radius: 6px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
}

/* Profile Image Upload Styles */
.profile-upload-container {
  position: relative;
  margin-top: 8px;
}

.upload-preview {
  position: relative;
  display: inline-block;
  margin-top: 12px;
}

.preview-image {
  width: 80px;
  height: 80px;
  border-radius: 8px;
  object-fit: cover;
  border: 2px solid #00ff80;
  box-shadow: 0 2px 8px rgba(63, 91, 217, 0.3);
}

.remove-image-btn {
  position: absolute;
  top: -8px;
  right: -8px;
  width: 24px;
  height: 24px;
  border: none;
  border-radius: 50%;
  background: rgba(220, 53, 69, 0.9);
  color: #1d2438;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  transition: all 0.3s ease;
}

.remove-image-btn:hover {
  background: rgba(220, 53, 69, 1);
  transform: scale(1.1);
}

.file-input {
  border: 2px dashed rgba(63, 91, 217, 0.3);
  background: rgba(63, 91, 217, 0.05);
  color: #059669;
  padding: 12px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.file-input:hover {
  border-color: rgba(63, 91, 217, 0.6);
  background: rgba(63, 91, 217, 0.1);
}

.file-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(63, 91, 217, 0.2);
}

/* Profile Initials Fallback */
.profile-initials-fallback {
  width: 45px;
  height: 45px;
  border-radius: 50%;
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #000;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 14px;
  border: 3px solid #00ff80;
  box-shadow: 0 2px 8px rgba(63, 91, 217, 0.3);
}

/* Large Profile Initials Fallback for View Modal */
.profile-initials-fallback-large {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #000;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 36px;
  border: 4px solid #00ff80;
  box-shadow: 0 4px 20px rgba(63, 91, 217, 0.3);
}

.btn-secondary.modal-action-btn:hover {
  background: #ffffff;
}

.btn-primary.modal-action-btn {
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
  border: none;
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-primary.modal-action-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
}

/* ===== COMPREHENSIVE RESPONSIVE DESIGN ===== */

/* Large Tablets and Small Laptops */
@media (min-width: 1025px) and (max-width: 1366px) {
  .user-management-screen {
    padding: 24px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
  }
  
  .table-container {
    overflow-x: auto;
  }
  
  .table-header {
    min-width: 1000px;
  }
  
  .table-row {
    min-width: 1000px;
  }
  
  .modal-content {
    width: 85%;
    max-width: 800px;
  }
}

/* Enhanced Mobile Responsiveness */
@media (max-width: 768px) {
  /* Enhanced Header */
  .page-header {
    flex-direction: column;
    gap: 20px;
    text-align: center;
    padding: 24px 20px;
    margin-bottom: 24px;
    border-radius: 16px;
  }
  
  .header-content h1 {
    font-size: 2.2rem;
    margin-bottom: 8px;
  }
  
  .header-content p {
    font-size: 1.1rem;
    line-height: 1.5;
  }
  
  .header-actions {
    flex-direction: column;
    gap: 16px;
    width: 100%;
  }
  
  .btn-primary {
    width: 100%;
    padding: 14px 24px;
    font-size: 1rem;
    justify-content: center;
    border-radius: 12px;
  }
  
  /* Enhanced Stats */
  .stats-grid {
    grid-template-columns: 1fr;
    gap: 16px;
    margin-bottom: 32px;
  }
  
  .stat-card {
    padding: 20px;
    border-radius: 16px;
    text-align: center;
  }
  
  .stat-icon {
    width: 60px;
    height: 60px;
    font-size: 1.8rem;
    margin: 0 auto 16px;
  }
  
  .stat-content h3 {
    font-size: 2rem;
    margin-bottom: 8px;
  }
  
  .stat-content p {
    font-size: 1rem;
    opacity: 0.9;
  }
  
  /* Enhanced Search & Filters */
  .search-filters {
    flex-direction: column;
    gap: 16px;
    padding: 20px;
    background: #ffffff;
    border-radius: 16px;
    margin-bottom: 24px;
  }
  
  .search-box {
    width: 100%;
    padding: 14px 18px;
    font-size: 1rem;
    border-radius: 12px;
  }
  
  .filter-options {
    flex-direction: column;
    gap: 12px;
    width: 100%;
  }
  
  .filter-select {
    width: 100%;
    padding: 14px 18px;
    font-size: 1rem;
    border-radius: 12px;
  }
  
  .btn-secondary {
    width: 100%;
    padding: 14px 24px;
    font-size: 1rem;
    justify-content: center;
    border-radius: 12px;
  }
  
  /* Enhanced Table */
  .users-container {
    padding: 20px;
    border-radius: 16px;
    background: #ffffff;
  }
  
  .table-header {
    flex-direction: column;
    gap: 20px;
    text-align: center;
    padding: 20px;
    background: rgba(63, 91, 217, 0.05);
    border-radius: 12px;
    margin-bottom: 24px;
  }
  
  .table-header h3 {
    font-size: 1.4rem;
    margin: 0;
  }
  
  .table-actions {
    flex-direction: column;
    gap: 12px;
    width: 100%;
  }
  
  .btn-export {
    width: 100%;
    padding: 12px 20px;
    font-size: 0.95rem;
    justify-content: center;
    border-radius: 10px;
  }
  
  /* Enhanced Table Rows */
  .table-row {
    grid-template-columns: 1fr;
    gap: 12px;
    padding: 20px;
    border-radius: 12px;
    background: #ffffff;
    margin-bottom: 16px;
    border: 1px solid rgba(15, 23, 42, 0.08);
  }
  
  .header-row {
    display: none;
  }
  
  .col-user,
  .col-email,
  .col-phone,
  .col-role,
  .col-status,
  .col-joined,
  .col-actions {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px 0;
    border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  }
  
  .col-user::before,
  .col-email::before,
  .col-phone::before,
  .col-role::before,
  .col-status::before,
  .col-joined::before,
  .col-actions::before {
    font-weight: 600;
    color: #059669;
    font-size: 0.9rem;
    margin-bottom: 4px;
  }
  
  .col-user::before { content: "👤 User: "; }
  .col-email::before { content: "📧 Email: "; }
  .col-phone::before { content: "📱 Phone: "; }
  .col-role::before { content: "🔑 Role: "; }
  .col-status::before { content: "📊 Status: "; }
  .col-joined::before { content: "📅 Joined: "; }
  .col-actions::before { content: "⚡ Actions: "; }
  
  /* Enhanced User Avatar */
  .user-avatar {
    width: 50px;
    height: 50px;
    margin: 0 auto;
  }
  
  .user-details h4 {
    font-size: 1.1rem;
    text-align: center;
    margin-bottom: 4px;
  }
  
  .user-details p {
    font-size: 0.9rem;
    text-align: center;
    opacity: 0.8;
  }
  
  /* Enhanced Action Buttons */
  .col-actions {
    flex-direction: row;
    justify-content: center;
    gap: 12px;
    padding: 16px 0;
    border-bottom: none;
  }
  
  .btn-action {
    padding: 10px 16px;
    font-size: 0.9rem;
    border-radius: 10px;
    min-width: 80px;
  }
  
  /* Enhanced Modals */
  .modal-content {
    width: 95%;
    max-width: none;
    margin: 20px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 16px;
  }
  
  .modal-header {
    padding: 24px 20px;
    border-radius: 16px 16px 0 0;
  }
  
  .modal-header h3 {
    font-size: 1.4rem;
    text-align: center;
  }
  
  .modal-body {
    padding: 24px 20px;
  }
  
  /* Enhanced Forms */
  .form-row {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .form-group {
    width: 100%;
  }
  
  .form-group label {
    font-size: 1rem;
    margin-bottom: 8px;
  }
  
  .form-control {
    padding: 14px 18px;
    font-size: 1rem;
    border-radius: 12px;
  }
  
  .form-actions {
    flex-direction: column;
    gap: 16px;
    margin-top: 32px;
  }
  
  .btn-secondary,
  .btn-primary {
    width: 100%;
    padding: 16px 24px;
    font-size: 1rem;
    justify-content: center;
    border-radius: 12px;
  }
  
  /* Enhanced View User Modal */
  .user-details-view {
    flex-direction: column;
    text-align: center;
    gap: 24px;
    margin-bottom: 32px;
  }
  
  .user-avatar-large {
    width: 100px;
    height: 100px;
    margin: 0 auto;
  }
  
  .user-info-grid {
    width: 100%;
  }
  
  .info-row {
    flex-direction: column;
    text-align: center;
    gap: 6px;
    margin-bottom: 20px;
    padding: 16px;
    background: #ffffff;
    border-radius: 10px;
    border: 1px solid rgba(15, 23, 42, 0.08);
  }
  
  .info-label {
    font-size: 1rem;
    color: #059669;
    font-weight: 600;
  }
  
  .info-value {
    font-size: 1.1rem;
    color: #e0e0e0;
    word-break: break-word;
  }
  
  .balance-value {
    font-size: 1.3rem;
    font-weight: 700;
    color: #059669 !important;
  }
  
  /* Enhanced KYC Section */
  .kyc-images-section {
    margin-top: 32px;
    padding-top: 32px;
  }
  
  .sub-section-title {
    font-size: 1.2rem;
    text-align: center;
    margin-bottom: 20px;
  }
  
  .kyc-image-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .kyc-image-item {
    padding: 20px;
    border-radius: 12px;
  }
  
  .image-label {
    font-size: 1rem;
    margin-bottom: 16px;
  }
  
  .kyc-document-image {
    max-height: 150px;
    border-radius: 10px;
  }
  
  /* Enhanced Bank Details */
  .bank-details-section,
  .kyc-details-section {
    padding: 24px;
    margin-top: 24px;
    border-radius: 16px;
  }
  
  .section-title {
    font-size: 1.2rem;
    text-align: center;
    margin-bottom: 20px;
  }
  
  /* Enhanced Profile Upload */
  .profile-upload-container {
    text-align: center;
  }
  
  .upload-preview {
    display: block;
    margin: 16px auto;
  }
  
  .preview-image {
    width: 80px;
    height: 80px;
    border-radius: 10px;
  }
  
  .remove-image-btn {
    width: 28px;
    height: 28px;
    font-size: 0.8rem;
  }
  
  /* Enhanced Pagination */
  .pagination {
    flex-direction: column;
    gap: 16px;
    align-items: center;
    margin-top: 32px;
    padding: 24px;
    background: #ffffff;
    border-radius: 16px;
  }
  
  .page-info {
    text-align: center;
    font-size: 1rem;
  }
  
  .page-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: center;
  }
  
  .btn-page {
    padding: 10px 16px;
    font-size: 0.9rem;
    border-radius: 10px;
    min-width: 44px;
  }
}

/* Small Mobile Devices */
@media (max-width: 480px) {
  .user-management-screen {
    padding: 16px;
  }
  
  .page-header {
    padding: 20px 16px;
    margin-bottom: 20px;
  }
  
  .header-content h1 {
    font-size: 1.8rem;
  }
  
  .header-content p {
    font-size: 1rem;
  }
  
  .btn-primary {
    padding: 12px 20px;
    font-size: 0.95rem;
  }
  
  .stats-grid {
    gap: 12px;
  }
  
  .stat-card {
    padding: 16px;
  }
  
  .stat-icon {
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
  }
  
  .stat-content h3 {
    font-size: 1.6rem;
  }
  
  .search-filters {
    padding: 16px;
  }
  
  .search-box,
  .filter-select {
    padding: 12px 16px;
    font-size: 0.95rem;
  }
  
  .users-container {
    padding: 16px;
  }
  
  .table-header {
    padding: 16px;
  }
  
  .table-header h3 {
    font-size: 1.2rem;
  }
  
  .table-row {
    padding: 16px;
    gap: 8px;
  }
  
  .user-avatar {
    width: 45px;
    height: 45px;
  }
  
  .user-details h4 {
    font-size: 1rem;
  }
  
  .user-details p {
    font-size: 0.85rem;
  }
  
  .btn-action {
    padding: 8px 12px;
    font-size: 0.8rem;
    min-width: 70px;
  }
  
  .modal-content {
    width: 98%;
    margin: 10px;
  }
  
  .modal-header,
  .modal-body {
    padding: 20px 16px;
  }
  
  .modal-header h3 {
    font-size: 1.2rem;
  }
  
  .user-avatar-large {
    width: 80px;
    height: 80px;
  }
  
  .info-row {
    padding: 12px;
    margin-bottom: 16px;
  }
  
  .info-label {
    font-size: 0.9rem;
  }
  
  .info-value {
    font-size: 1rem;
  }
  
  .kyc-image-item {
    padding: 16px;
  }
  
  .kyc-document-image {
    max-height: 120px;
  }
  
  .bank-details-section,
  .kyc-details-section {
    padding: 20px 16px;
  }
  
  .section-title {
    font-size: 1.1rem;
  }
  
  .preview-image {
    width: 60px;
    height: 60px;
  }
  
  .remove-image-btn {
    width: 24px;
    height: 24px;
    font-size: 0.7rem;
  }
  
  .pagination {
    padding: 20px 16px;
  }
  
  .page-buttons {
    gap: 6px;
  }
  
  .btn-page {
    padding: 8px 12px;
    font-size: 0.8rem;
    min-width: 40px;
  }
}

/* Landscape Mobile */
@media (max-width: 768px) and (orientation: landscape) {
  .user-management-screen {
    padding: 16px 24px;
  }
  
  .page-header {
    flex-direction: row;
    gap: 24px;
    text-align: left;
    padding: 20px 24px;
  }
  
  .header-content h1 {
    font-size: 1.8rem;
  }
  
  .header-actions {
    flex-direction: row;
    gap: 20px;
    width: auto;
  }
  
  .btn-primary {
    width: auto;
    padding: 12px 24px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
  }
  
  .search-filters {
    flex-direction: row;
    gap: 20px;
    align-items: center;
  }
  
  .search-box {
    width: auto;
    min-width: 200px;
  }
  
  .filter-options {
    flex-direction: row;
    gap: 16px;
    width: auto;
  }
  
  .filter-select {
    width: auto;
    min-width: 120px;
  }
  
  .btn-secondary {
    width: auto;
    padding: 12px 24px;
  }
  
  .table-header {
    flex-direction: row;
    gap: 20px;
    text-align: left;
    align-items: center;
  }
  
  .table-actions {
    flex-direction: row;
    gap: 16px;
    width: auto;
  }
  
  .btn-export {
    width: auto;
    padding: 10px 20px;
  }
  
  .modal-content {
    max-height: 80vh;
  }
  
  .user-details-view {
    flex-direction: row;
    text-align: left;
    gap: 24px;
  }
  
  .info-row {
    flex-direction: row;
    text-align: left;
    justify-content: space-between;
    padding: 12px 16px;
  }
  
  .kyc-image-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
  }
  
  .pagination {
    flex-direction: row;
    gap: 20px;
    align-items: center;
  }
  
  .page-buttons {
    gap: 12px;
  }
}

/* High DPI Displays */
@media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
  .user-avatar,
  .user-avatar-large img,
  .kyc-document-image,
  .preview-image {
    image-rendering: -webkit-optimize-contrast;
    image-rendering: crisp-edges;
  }
}

/* Touch Device Optimizations */
@media (hover: none) and (pointer: coarse) {
  .btn-action,
  .btn-page,
  .btn-primary,
  .btn-secondary {
    min-height: 44px;
    min-width: 44px;
  }
  
  .table-row {
    padding: 20px;
    gap: 16px;
  }
  
  .col-actions {
    gap: 16px;
  }
  
  .btn-action {
    padding: 12px 20px;
    font-size: 1rem;
  }
  
  .modal-content {
    margin: 10px;
  }
  
  .form-control {
    padding: 16px 20px;
    font-size: 1rem;
  }
  
  .btn-page {
    padding: 12px 18px;
    font-size: 1rem;
  }
}

/* Accessibility Improvements */
@media (prefers-reduced-motion: reduce) {
  .btn-primary,
  .btn-secondary,
  .btn-action,
  .btn-page,
  .stat-card,
  .modal-content,
  .table-row,
  .kyc-image-item {
    transition: none;
  }
  
  .btn-primary:hover,
  .btn-secondary:hover,
  .btn-action:hover,
  .btn-page:hover,
  .stat-card:hover,
  .kyc-image-item:hover {
    transform: none;
  }
}

/* Dark Mode Support */
@media (prefers-color-scheme: dark) {
  .user-management-screen {
    background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
  }
  
  .stat-card,
  .table-row,
  .modal-content,
  .kyc-image-item,
  .bank-details-section,
  .kyc-details-section {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.08);
  }
}

/* ===== Obsidian Institutional Modal Polish (View / Edit / Add User) ===== */
.modal-overlay {
  position: fixed !important;
  inset: 0 !important;
  z-index: 2000 !important;
  background: rgba(2, 4, 8, 0.86) !important;
  backdrop-filter: blur(10px) !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  padding: 20px !important;
}

.modal-overlay .modal-content {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 18px !important;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.8) !important;
  width: 100% !important;
  max-width: 680px !important;
  max-height: 88vh !important;
  display: flex !important;
  flex-direction: column !important;
  overflow: hidden !important;
  padding: 0 !important;
  color: #1d2438 !important;
}

.modal-overlay .modal-header {
  padding: 18px 24px !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  background: #ffffff !important;
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  flex-shrink: 0 !important;
  margin: 0 !important;
}

.modal-overlay .modal-header h3 {
  font-size: 18px !important;
  font-weight: 800 !important;
  color: #1d2438 !important;
  margin: 0 !important;
  letter-spacing: -0.02em !important;
}

.modal-overlay .close-btn,
.modal-overlay .modal-close {
  width: 34px !important;
  height: 34px !important;
  border-radius: 9px !important;
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  color: #64748b !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  cursor: pointer !important;
  font-size: 18px !important;
}

.modal-overlay .close-btn:hover,
.modal-overlay .modal-close:hover {
  background: #ffffff !important;
  color: #1d2438 !important;
}

.modal-overlay .modal-body {
  padding: 22px 24px !important;
  overflow-y: auto !important;
  flex: 1 1 auto !important;
  max-height: none !important;
}

.modal-overlay .form-row,
.modal-overlay .form-grid {
  display: grid !important;
  grid-template-columns: repeat(2, 1fr) !important;
  gap: 16px !important;
  margin-bottom: 16px !important;
}

.modal-overlay .form-group {
  display: flex !important;
  flex-direction: column !important;
  gap: 6px !important;
  margin-bottom: 0 !important;
}

.modal-overlay .form-group label {
  font-size: 12.5px !important;
  font-weight: 600 !important;
  color: #1d2438 !important;
  margin: 0 !important;
}

.modal-overlay .form-group input,
.modal-overlay .form-group select,
.modal-overlay .form-group textarea {
  width: 100% !important;
  height: auto !important;
  min-height: 42px !important;
  line-height: 1.4 !important;
  padding: 10px 13px !important;
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 10px !important;
  color: #1d2438 !important;
  font-size: 13.5px !important;
  outline: none !important;
  box-sizing: border-box !important;
}

.modal-overlay .form-group select option {
  background: #ffffff !important;
  color: #1d2438 !important;
}

.modal-overlay .form-group input:focus,
.modal-overlay .form-group select:focus,
.modal-overlay .form-group textarea:focus {
  border-color: #059669 !important;
  box-shadow: 0 0 0 3px rgba(0, 229, 153, 0.14) !important;
}

.modal-overlay .modal-footer,
.modal-overlay .form-actions {
  padding: 16px 24px !important;
  margin: 18px -24px -22px !important;
  border-top: 1px solid rgba(15, 23, 42, 0.08) !important;
  background: #ffffff !important;
  display: flex !important;
  justify-content: flex-end !important;
  gap: 10px !important;
  flex-shrink: 0 !important;
}

.modal-overlay .btn-cancel,
.modal-overlay .btn-secondary {
  padding: 10px 18px !important;
  border-radius: 10px !important;
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  color: #1d2438 !important;
  font-size: 13.5px !important;
  font-weight: 600 !important;
  cursor: pointer !important;
}

.modal-overlay .btn-submit,
.modal-overlay .btn-save,
.modal-overlay .btn-primary {
  padding: 10px 20px !important;
  border-radius: 10px !important;
  background: #00e599 !important;
  color: #03150e !important;
  border: none !important;
  font-size: 13.5px !important;
  font-weight: 700 !important;
  cursor: pointer !important;
}

/* View Modal Sections */
.modal-overlay .bank-details-section,
.modal-overlay .kyc-details-section,
.modal-overlay .user-detail-section,
.modal-overlay .detail-card {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 12px !important;
  padding: 16px !important;
  margin-bottom: 14px !important;
}

@media (max-width: 640px) {
  .modal-overlay .form-row,
  .modal-overlay .form-grid {
    grid-template-columns: 1fr !important;
  }
}

/* ===== Obsidian Institutional Page Polish (/admin/user-management) ===== */
.user-management-screen {
  background: #f4f6fb !important;
  color: #1d2438 !important;
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif !important;
  padding: 28px 32px 72px !important;
  min-height: 100vh !important;
}

.user-management-screen .page-header,
.user-management-screen .header-section {
  background: transparent !important;
  border: none !important;
  box-shadow: none !important;
  padding: 0 0 22px !important;
  margin-bottom: 0 !important;
}

.user-management-screen .page-title {
  font-size: clamp(24px, 3vw, 32px) !important;
  font-weight: 800 !important;
  letter-spacing: -0.03em !important;
  color: #1d2438 !important;
  -webkit-text-fill-color: #1d2438 !important;
  background: none !important;
}

.user-management-screen .page-subtitle {
  color: #64748b !important;
  font-size: 14.5px !important;
}

/* KPI Stat Cards */
.user-management-screen .stats-grid,
.user-management-screen .stats-cards {
  display: grid !important;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)) !important;
  gap: 16px !important;
  margin-bottom: 22px !important;
}

.user-management-screen .stat-card {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 14px !important;
  padding: 20px 22px !important;
  box-shadow: none !important;
}

.user-management-screen .stat-number,
.user-management-screen .stat-value {
  font-family: "JetBrains Mono", ui-monospace, monospace !important;
  color: #1d2438 !important;
  font-weight: 700 !important;
}

/* Search & Filter Bar */
.user-management-screen .search-filter-section,
.user-management-screen .controls-section,
.user-management-screen .filters-bar {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 14px !important;
  padding: 16px 18px !important;
  margin-bottom: 22px !important;
}

.user-management-screen .search-input,
.user-management-screen .filter-select {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 10px !important;
  color: #1d2438 !important;
  min-height: 40px !important;
}

.user-management-screen .search-input:focus,
.user-management-screen .filter-select:focus {
  border-color: #059669 !important;
  box-shadow: 0 0 0 3px rgba(0, 229, 153, 0.14) !important;
}

/* Users Table Container */
.user-management-screen .users-table-section,
.user-management-screen .table-container {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 16px !important;
  overflow: hidden !important;
  box-shadow: none !important;
}

.user-management-screen .section-header,
.user-management-screen .table-header-bar {
  padding: 18px 22px !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  gap: 12px !important;
  margin: 0 !important;
}

.user-management-screen .table-header {
  background: #ffffff !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  color: #64748b !important;
  font-size: 11.5px !important;
  font-weight: 700 !important;
  letter-spacing: 0.08em !important;
  text-transform: uppercase !important;
}

.user-management-screen .table-row {
  background: transparent !important;
  border: none !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 0 !important;
  margin: 0 !important;
  transition: background 0.18s ease !important;
}

.user-management-screen .table-row:hover {
  background: #ffffff !important;
  transform: none !important;
}

/* Keep action buttons on one clean horizontal line */
.user-management-screen .actions-cell,
.user-management-screen .action-buttons {
  display: flex !important;
  flex-wrap: nowrap !important;
  align-items: center !important;
  gap: 6px !important;
}

.user-management-screen .action-btn,
.user-management-screen .btn-action {
  width: 32px !important;
  height: 32px !important;
  padding: 0 !important;
  border-radius: 8px !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  flex-shrink: 0 !important;
}

.user-management-screen .btn-deactivate {
  background: rgba(245, 158, 11, 0.14) !important;
  border: 1px solid rgba(245, 158, 11, 0.35) !important;
  color: #b45309 !important;
}

.user-management-screen .btn-deactivate:hover {
  background: #fbbf24 !important;
  color: #1c1002 !important;
}

.user-management-screen .btn-activate {
  background: rgba(0, 229, 153, 0.14) !important;
  border: 1px solid rgba(0, 229, 153, 0.35) !important;
  color: #059669 !important;
}

.user-management-screen .btn-activate:hover {
  background: #00e599 !important;
  color: #03150e !important;
}

.user-management-screen .btn-add,
.user-management-screen .add-user-btn {
  background: #00e599 !important;
  color: #03150e !important;
  border: none !important;
  border-radius: 10px !important;
  font-weight: 700 !important;
  padding: 10px 18px !important;
}

.user-management-screen .btn-export,
.user-management-screen .export-btn {
  background: rgba(56, 189, 248, 0.12) !important;
  border: 1px solid rgba(56, 189, 248, 0.3) !important;
  color: #0284c7 !important;
  border-radius: 9px !important;
  padding: 8px 14px !important;
  font-size: 13px !important;
  font-weight: 600 !important;
}

.user-management-screen .btn-export:hover,
.user-management-screen .export-btn:hover {
  background: #38bdf8 !important;
  color: #031524 !important;
}

.user-management-screen .btn-export-pdf {
  background: rgba(244, 63, 94, 0.12) !important;
  border-color: rgba(244, 63, 94, 0.32) !important;
  color: #e11d48 !important;
}

.user-management-screen .btn-export-pdf:hover {
  background: #f43f5e !important;
  color: #1d2438 !important;
}

@media (max-width: 768px) {
  .user-management-screen {
    padding: 18px 16px 88px !important;
  }
}

/* ===== Users List header: single clean row, buttons inline ===== */
.user-management-screen .users-container {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 16px !important;
  overflow: hidden !important;
  padding: 0 !important;
}

.user-management-screen .users-container .table-header {
  display: flex !important;
  flex-direction: row !important;
  flex-wrap: wrap !important;
  justify-content: space-between !important;
  align-items: center !important;
  gap: 12px !important;
  background: transparent !important;
  border: none !important;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08) !important;
  padding: 18px 22px !important;
  margin: 0 !important;
  text-transform: none !important;
  letter-spacing: normal !important;
  font-size: inherit !important;
  color: #1d2438 !important;
}

.user-management-screen .users-container .table-header h3 {
  font-size: 16.5px !important;
  font-weight: 700 !important;
  color: #1d2438 !important;
  text-transform: none !important;
  letter-spacing: -0.01em !important;
  margin: 0 !important;
}

.user-management-screen .table-actions {
  display: flex !important;
  flex-direction: row !important;
  flex-wrap: wrap !important;
  align-items: center !important;
  gap: 8px !important;
}

.user-management-screen .table-actions button {
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  width: auto !important;
  height: 36px !important;
  padding: 0 14px !important;
  border-radius: 9px !important;
  font-size: 12.5px !important;
  font-weight: 600 !important;
  white-space: nowrap !important;
  margin: 0 !important;
  cursor: pointer !important;
}

.user-management-screen .table-actions .btn-refresh {
  background: rgba(0, 229, 153, 0.12) !important;
  border: 1px solid rgba(0, 229, 153, 0.3) !important;
  color: #059669 !important;
}

.user-management-screen .table-actions .btn-refresh:hover:not(:disabled) {
  background: #00e599 !important;
  color: #03150e !important;
}

.user-management-screen .table-actions .btn-export {
  background: rgba(56, 189, 248, 0.12) !important;
  border: 1px solid rgba(56, 189, 248, 0.3) !important;
  color: #0284c7 !important;
}

.user-management-screen .table-actions .btn-export:hover {
  background: #38bdf8 !important;
  color: #031524 !important;
}

.user-management-screen .table-actions .btn-export-pdf {
  background: rgba(244, 63, 94, 0.12) !important;
  border: 1px solid rgba(244, 63, 94, 0.32) !important;
  color: #e11d48 !important;
}

.user-management-screen .table-actions .btn-export-pdf:hover {
  background: #f43f5e !important;
  color: #1d2438 !important;
}

@media (max-width: 640px) {
  .user-management-screen .users-container .table-header {
    flex-direction: column !important;
    align-items: stretch !important;
  }
  .user-management-screen .table-actions {
    justify-content: flex-start !important;
  }
}

</style>

