import axios from 'axios';
import { Platform } from 'react-native';

// Replace with your actual server IP
const BASE_URL = 'http://10.0.2.2:8000/api'; 

const apiClient = axios.create({
  baseURL: BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

let authToken = null;

export const setAuthToken = (token) => {
  authToken = token;
  if (token) {
    apiClient.defaults.headers.common['Authorization'] = `Bearer ${token}`;
  } else {
    delete apiClient.defaults.headers.common['Authorization'];
  }
};

export const authApi = {
  login: async (username, password) => {
    try {
      const response = await apiClient.post('/mobile/login', { username, password });
      return response.data;
    } catch (error) {
      throw error.response ? error.response.data : error;
    }
  },
  register: async (userData) => {
      const response = await apiClient.post('/mobile/register', userData);
      return response.data;
  },
  dashboard: async () => {
      const response = await apiClient.get('/mobile/dashboard');
      return response.data;
  }
};

export const productApi = {
    list: async (page = 1, limit = 20) => {
        const response = await apiClient.get(`/mobile/products?page=${page}&limit=${limit}`);
        return response.data;
    },
    get: async (id) => {
        const response = await apiClient.get(`/mobile/products/${id}`);
        return response.data;
    }
};

export const syncApi = {
    pull: async (lastPulledAt) => {
        const response = await apiClient.post('/mobile/sync/pull', { last_pulled_at: lastPulledAt });
        return response.data;
    },
    push: async (changes) => {
        const response = await apiClient.post('/mobile/sync/push', { changes });
        return response.data;
    }
}

export default apiClient;
