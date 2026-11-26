import React, { createContext, useState, useContext, useEffect } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { loginUser, setAuthToken } from '../_utils/api';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [token, setToken] = useState(null);

  useEffect(() => {
    const loadStoredData = async () => {
      try {
        const storedToken = await AsyncStorage.getItem('authToken');
        const storedUser = await AsyncStorage.getItem('userData');

        if (storedToken && storedUser) {
          setAuthToken(storedToken);
          setToken(storedToken);
          setUser(JSON.parse(storedUser));
        }
      } catch (error) {
        console.error('Error loading auth data:', error);
      } finally {
        setIsLoading(false);
      }
    };

    loadStoredData();
  }, []);

  const login = async (email, password) => {
    try {
      const response = await loginUser(email, password);
      if (!response.success || !response.data?.token || !response.data?.user) {
        return { success: false, message: response.message || 'Login failed.' };
      }

      const { token: nextToken } = response.data;
      const nextUser = {
        ...response.data.user,
        role: response.data.user.role_name || response.data.user.role,
      };
      await AsyncStorage.setItem('authToken', nextToken);
      await AsyncStorage.setItem('userData', JSON.stringify(nextUser));
      setAuthToken(nextToken);
      setToken(nextToken);
      setUser(nextUser);
      return { success: true };
    } catch (error) {
      return {
        success: false,
        message: error?.message || 'Unable to complete login. Please try again.',
      };
    }
  };

  const logout = async () => {
    setAuthToken(null);
    await AsyncStorage.removeItem('authToken');
    await AsyncStorage.removeItem('userData');
    setToken(null);
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, token, isLoading, login, logout }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within AuthProvider');
  }
  return context;
};
