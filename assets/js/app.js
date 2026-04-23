// app.js - JavaScript functionality for the authentication app

// Form validation
function validatePassword(password) {
  
  return password.length >= 8;
}

function validatePasswordMatch(password, confirmPassword) {
  return password === confirmPassword;
}

function showError(input, message) {
  const errorElement = input.parentElement.querySelector('.form-error');
  if (errorElement) {
    errorElement.textContent = message;
  } else {
    const error = document.createElement('div');
    error.className = 'form-error';
    error.textContent = message;
    input.parentElement.appendChild(error);
  }
}

function clearError(input) {
  const errorElement = input.parentElement.querySelector('.form-error');
  if (errorElement) {
    errorElement.remove();
  }
}

function validateForm(form) {
  let isValid = true;
  const password = form.querySelector('#password');
  const newPassword = form.querySelector('#new_password');
  const confirmPassword = form.querySelector('#confirm_password');

  if (password) {
    if (!validatePassword(password.value)) {
      showError(password, 'Password must be at least 8 characters long.');
      isValid = false;
    } else {
      clearError(password);
    }
  }

  if (newPassword) {
    if (newPassword.value && !validatePassword(newPassword.value)) {
      showError(newPassword, 'Password must be at least 8 characters long.');
      isValid = false;
    } else {
      clearError(newPassword);
    }
  }

  if (confirmPassword && password) {
    if (!validatePasswordMatch(password.value, confirmPassword.value)) {
      showError(confirmPassword, 'Passwords do not match.');
      isValid = false;
    } else {
      clearError(confirmPassword);
    }
  }

  return isValid;
}

// Modal functionality
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('show');
    document.body.style.overflow = '';
  }
}

// Toast functionality
function showToast(message, type = 'success') {
  const toastContainer = document.querySelector('.toast-container') || createToastContainer();
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;

  const icon = type === 'success' ? '✓' : '✕';
  const iconClass = type === 'success' ? 'text-green' : 'text-red';

  toast.innerHTML = `
    <span class="toast-icon ${iconClass}">${icon}</span>
    <span class="toast-message">${message}</span>
    <button class="toast-close" onclick="this.parentElement.remove()">×</button>
  `;

  toastContainer.appendChild(toast);

  // Auto remove after 5 seconds
  setTimeout(() => {
    if (toast.parentElement) {
      toast.remove();
    }
  }, 5000);
}

function createToastContainer() {
  const container = document.createElement('div');
  container.className = 'toast-container';
  document.body.appendChild(container);
  return container;
}

// Multi-step form functionality
let currentStep = 1;
const totalSteps = 2;

function showStep(step) {
  // Hide all steps
  document.querySelectorAll('.form-step').forEach(stepEl => {
    stepEl.classList.remove('active');
  });

  // Show current step
  const currentStepEl = document.getElementById(`step${step}`);
  if (currentStepEl) {
    currentStepEl.classList.add('active');
  }

  // Update progress indicator
  updateProgressIndicator(step);

  currentStep = step;
}

function updateProgressIndicator(step) {
  // Update step indicators
  document.querySelectorAll('.progress-step').forEach((indicator, index) => {
    const stepNumber = index + 1;
    if (stepNumber === step) {
      indicator.classList.add('active');
    } else {
      indicator.classList.remove('active');
    }
  });
}

function validateStep1() {
  const firstName = document.getElementById('first_name');
  const lastName = document.getElementById('last_name');
  const email = document.getElementById('email_address');
  const password = document.getElementById('password');
  const confirmPassword = document.getElementById('confirm_password');

  let isValid = true;

  // Clear previous errors
  [firstName, lastName, email, password, confirmPassword].forEach(input => {
    if (input) clearError(input);
  });

  // Validate required fields
  if (!firstName.value.trim()) {
    showError(firstName, 'First name is required.');
    isValid = false;
  }

  if (!lastName.value.trim()) {
    showError(lastName, 'Last name is required.');
    isValid = false;
  }

  if (!email.value.trim()) {
    showError(email, 'Email is required.');
    isValid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
    showError(email, 'Please enter a valid email address.');
    isValid = false;
  }

  if (password && !validatePassword(password.value)) {
    showError(password, 'Password must be at least 8 characters long.');
    isValid = false;
  }

  if (confirmPassword && password && !validatePasswordMatch(password.value, confirmPassword.value)) {
    showError(confirmPassword, 'Passwords do not match.');
    isValid = false;
  }

  return isValid;
}

// Event listeners for multi-step form
document.addEventListener('DOMContentLoaded', function() {
  const proceedBtn = document.getElementById('proceedBtn');
  const backBtn = document.getElementById('backBtn');
  const registerForm = document.getElementById('registerForm');

  if (proceedBtn) {
    proceedBtn.addEventListener('click', function() {
      if (validateStep1()) {
        showStep(2);
      }
    });
  }

  if (backBtn) {
    backBtn.addEventListener('click', function() {
      showStep(1);
    });
  }

  if (registerForm) {
    registerForm.addEventListener('submit', function(e) {
      if (currentStep === 1) {
        e.preventDefault();
        if (validateStep1()) {
          showStep(2);
        }
      }
    });
  }

  // Initialize first step
  showStep(1);

  // Form validation
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e) {
      if (!validateForm(form)) {
        e.preventDefault();
      }
    });
  });

  // Real-time validation for password fields
  const passwordInputs = document.querySelectorAll('#password, #confirm_password, #new_password, #edit_password, #edit_confirm_password');
  passwordInputs.forEach(input => {
    input.addEventListener('input', function() {
      const form = input.closest('form');
      if (form) {
        validateForm(form);
      }
    });
  });

  // Modal event listeners
  const editProfileBtn = document.getElementById('edit-profile-btn');
  if (editProfileBtn) {
    editProfileBtn.addEventListener('click', () => openModal('edit-profile-modal'));
  }

  const modalCloseBtns = document.querySelectorAll('.modal-close');
  modalCloseBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal');
      if (modal) {
        closeModal(modal.id);
      }
    });
  });

  // Close modal when clicking outside
  const modals = document.querySelectorAll('.modal');
  modals.forEach(modal => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        closeModal(modal.id);
      }
    });
  });

  // Cancel button in modal
  const cancelBtns = document.querySelectorAll('.btn-cancel');
  cancelBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal');
      if (modal) {
        closeModal(modal.id);
      }
    });
  });
});
