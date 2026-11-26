import Constants from 'expo-constants';
import { Platform } from 'react-native';

const getDefaultApiUrl = () => {
  if (process.env.EXPO_PUBLIC_API_URL) {
    return process.env.EXPO_PUBLIC_API_URL;
  }

  const hostUri =
    Constants.expoConfig?.hostUri ||
    Constants.manifest?.debuggerHost ||
    Constants.manifest2?.extra?.expoGo?.debuggerHost;

  const host = hostUri
    ? new URL(`http://${hostUri}`).hostname
    : Platform.OS === 'android'
      ? '10.0.2.2'
      : 'localhost';
  return `http://${host}/hospital_lab/server/php/Apis.php`;
};

export const ENV = {
  API_URL: getDefaultApiUrl(),
  API_TIMEOUT: parseInt(process.env.EXPO_PUBLIC_API_TIMEOUT, 10) || 30000,
  
  APP_ENV: process.env.EXPO_PUBLIC_APP_ENV || 'development',
  APP_NAME: process.env.EXPO_PUBLIC_APP_NAME || 'Hospital Lab Management',
  DEBUG: process.env.EXPO_PUBLIC_DEBUG === 'true',
  ENABLE_LOGGING: process.env.EXPO_PUBLIC_ENABLE_LOGGING === 'true',
  
  isDevelopment: () => process.env.EXPO_PUBLIC_APP_ENV === 'development',
  isProduction: () => process.env.EXPO_PUBLIC_APP_ENV === 'production',
  isStaging: () => process.env.EXPO_PUBLIC_APP_ENV === 'staging',
  isDebug: () => process.env.EXPO_PUBLIC_DEBUG === 'true',
};

if (ENV.DEBUG) {
  console.log('📱 Environment Configuration:', {
    API_URL: ENV.API_URL,
    API_TIMEOUT: ENV.API_TIMEOUT,
    APP_ENV: ENV.APP_ENV,
    DEBUG: ENV.DEBUG,
  });
}

export default ENV;