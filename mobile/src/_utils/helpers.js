export const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

export const getStatusColor = (status) => {
  const colors = {
    pending: '#FFA500',
    sample_collected: '#1E90FF',
    in_progress: '#FFD700',
    completed: '#28A745',
    cancelled: '#DC3545',
    draft: '#6C757D',
    verified: '#28A745',
    unpaid: '#DC3545',
    paid: '#28A745',
    partial: '#FFA500',
  };
  return colors[status] || '#6C757D';
};

export const getStatusLabel = (status) => {
  const labels = {
    pending: 'Pending',
    sample_collected: 'Sample Collected',
    in_progress: 'In Progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
    draft: 'Draft',
    verified: 'Verified',
    unpaid: 'Unpaid',
    paid: 'Paid',
    partial: 'Partial',
  };
  return labels[status] || status;
};

export const capitalizeFirst = (string) => {
  if (!string) return '';
  return string.charAt(0).toUpperCase() + string.slice(1);
};

export const truncateText = (text, maxLength = 30) => {
  if (!text) return '';
  if (text.length <= maxLength) return text;
  return text.substring(0, maxLength) + '...';
};

export const calculateAge = (dob) => {
  if (!dob) return 'N/A';
  const birthDate = new Date(dob);
  const ageDiff = Date.now() - birthDate.getTime();
  const ageDate = new Date(ageDiff);
  return Math.abs(ageDate.getUTCFullYear() - 1970);
};

export const validateEmail = (email) => {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
};

export const validatePhone = (phone) => {
  const re = /^[0-9]{10,15}$/;
  return re.test(phone);
};

export const isValidPassword = (password) => {
  return password.length >= 8 && password.length <= 72 &&
    /[a-z]/.test(password) && /[A-Z]/.test(password) &&
    /\d/.test(password) && /[^A-Za-z\d]/.test(password);
};
