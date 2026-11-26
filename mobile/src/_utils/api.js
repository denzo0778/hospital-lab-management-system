import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';
import ENV from '../utils/environment';

const API_BASE_URL = ENV.API_URL.replace(/\/+$/, '');
const API_TIMEOUT = ENV.API_TIMEOUT;
const DEBUG = ENV.DEBUG;
let authToken = null;

const log = (type, message) => {
  if (DEBUG) {
    console.log(`[API ${type.toUpperCase()}]`, message);
  }
};

export const setAuthToken = (token) => {
  authToken = token;
};

const api = axios.create({
  baseURL: API_BASE_URL,
  timeout: API_TIMEOUT,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

api.interceptors.request.use(async (config) => {
  const token = authToken || await AsyncStorage.getItem('authToken');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
    config.headers['X-Auth-Token'] = token;
  }
  log('request', `${config.method.toUpperCase()} ${config.url} (authenticated: ${Boolean(token)})`);
  return config;
});

api.interceptors.response.use(
  (response) => {
    log('response', `${response.status} ${response.config.method.toUpperCase()} ${response.config.url}`);
    return response;
  },
  async (error) => {
    if (!error.response) {
      log('error', error.message || 'Network Error');
      return Promise.reject({
        success: false,
        message: `Unable to reach ${API_BASE_URL}. Check that the backend is running and your device is on the same network.`,
      });
    }

    if (error.response.status === 401) {
      authToken = null;
      await AsyncStorage.removeItem('authToken');
      await AsyncStorage.removeItem('userData');
    }

    return Promise.reject({
      success: false,
      message: error.response.data?.message || 'An error occurred',
      status: error.response.status,
    });
  }
);

const postAction = async (action, data) => {
  const response = await api.post('', data, { params: { action } });
  return response.data;
};

export const getDashboardStats = async () => {
  const response = await api.get('', { params: { action: 'getDashboardStats' } });
  return response.data;
};

export const loginUser = (email, password) => postAction('login', { email, password });

export const registerUser = (userData) => postAction('register', userData);

export const requestPasswordReset = (email) => postAction('forgotPassword', { email });

export const resetPassword = (resetData) => postAction('resetPassword', resetData);

export const fetchPatients = async () => {
  const response = await api.get('', { params: { action: 'getPatients' } });
  return response.data;
};

export const createPatient = (patientData) => postAction('createPatient', patientData);

export const fetchTests = async () => {
  const response = await api.get('', { params: { action: 'getTests' } });
  return response.data;
};

export const fetchOrders = async (params = {}) => {
  const response = await api.get('', { params: { action: 'getOrders', ...params } });
  return response.data;
};

export const fetchDoctorResults = async () => {
  const response = await api.get('', { params: { action: 'getDoctorResults' } });
  return response.data;
};

export const fetchPendingVerification = async () => {
  const response = await api.get('', { params: { action: 'getPendingVerification' } });
  return response.data;
};

export const verifyResult = (result_id) => postAction('verifyResult', { result_id });

export const createOrder = (orderData) => postAction('createOrder', orderData);

export const submitResults = (resultData) => postAction('submitResults', resultData);

export const fetchInvoices = async () => {
  const response = await api.get('', { params: { action: 'getInvoices' } });
  return response.data;
};

export const createInvoice = (order_id) => postAction('createInvoice', { order_id });

export const collectSample = (sampleData) => postAction('collectSample', sampleData);

export const cancelOrder = (order_id, reason) => postAction('cancelOrder', { order_id, reason });

export const updateInvoicePayment = (invoice_id, amount, payment_status) =>
  postAction('updateInvoicePayment', { invoice_id, amount, payment_status });

export const fetchNotifications = async () => {
  const response = await api.get('', { params: { action: 'getNotifications' } });
  return response.data;
};

export const markNotificationRead = (notification_id) =>
  postAction('markNotificationRead', { notification_id });

export const updateUserProfile = (profileData) => postAction('updateUserProfile', profileData);

export const fetchAdminUsers = async () => {
  const response = await api.get('', { params: { action: 'getAdminUsers' } });
  return response.data;
};

export const createManagedUser = (userData) => postAction('createManagedUser', userData);

export const setManagedUserActive = (user_id, is_active) =>
  postAction('setManagedUserActive', { user_id, is_active });

export const fetchSystemSettings = async () => {
  const response = await api.get('', { params: { action: 'getSystemSettings' } });
  return response.data;
};

export const saveSystemSettings = (settings) => postAction('updateSystemSettings', settings);

export default api;
