import React, { useState } from 'react';
import { ActivityIndicator, Alert, ImageBackground, KeyboardAvoidingView, Platform, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { useRouter } from 'expo-router';
import { requestPasswordReset } from '../../src/_utils/api';
import { validateEmail } from '../../src/_utils/helpers';

export default function ForgotPasswordScreen() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const backgroundImage = require('../../assets/images/hospital1.jpg');
                                                  
  const handleSubmit = async () => {
    if (!validateEmail(email)) {
      Alert.alert('Error', 'Please enter a valid email address');
      return;
    }
    setIsLoading(true);
    try {
      const result = await requestPasswordReset(email);
      if (!result.success) {
        Alert.alert('Error', result.message);
        return;
      }
      const token = result.data?.token;
      Alert.alert('Request sent', result.message, token ? [{ text: 'Open reset form', onPress: () => router.push({ pathname: '/(auth)/reset-password', params: { token } }) }] : [{ text: 'OK' }]);
    } catch (error) {
      Alert.alert('Error', error.message || 'Network error. Please try again.');
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <ImageBackground source={backgroundImage} style={styles.backgroundImage} resizeMode="cover">
      <KeyboardAvoidingView style={styles.container} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
        <View style={styles.card}>
          <Text style={styles.title}>Forgot Password</Text>
          <Text style={styles.subtitle}>Enter your email to receive a password reset link</Text>
          <Text style={styles.label}>Email Address</Text>
          <TextInput style={styles.input} placeholder="Enter your registered email" value={email} onChangeText={setEmail} keyboardType="email-address" autoCapitalize="none" />
          <TouchableOpacity style={styles.primaryButton} onPress={handleSubmit} disabled={isLoading}>
            {isLoading ? <ActivityIndicator color="#fff" /> : <Text style={styles.primaryButtonText}>Send Reset Link</Text>}
          </TouchableOpacity>
          <TouchableOpacity style={styles.linkButton} onPress={() => router.replace('/(auth)/login')}>
            <Text style={styles.linkText}>Back to Login</Text>
          </TouchableOpacity>
        </View>
      </KeyboardAvoidingView>
    </ImageBackground>
  );
}

const styles = StyleSheet.create({
  backgroundImage: { flex: 1, width: '100%', height: '100%' },
  container: { flex: 1, backgroundColor: 'rgba(245, 246, 250, 0.82)', justifyContent: 'center', padding: 24 },
  card: { backgroundColor: 'rgba(255,255,255,0.96)', borderRadius: 20, padding: 28, elevation: 4 },
  title: { color: '#1A237E', fontSize: 28, fontWeight: '700', textAlign: 'center' },
  subtitle: { color: '#666', fontSize: 14, textAlign: 'center', marginTop: 8, marginBottom: 28 },
  label: { color: '#333', fontSize: 14, fontWeight: '600', marginBottom: 8 },
  input: { backgroundColor: '#fff', borderColor: '#E0E0E0', borderRadius: 12, borderWidth: 1, fontSize: 16, marginBottom: 20, padding: 15 },
  primaryButton: { alignItems: 'center', backgroundColor: '#1A237E', borderRadius: 12, padding: 16 },
  primaryButtonText: { color: '#fff', fontSize: 16, fontWeight: '700' },
  linkButton: { alignItems: 'center', marginTop: 20 },
  linkText: { color: '#1A237E', fontSize: 14, fontWeight: '600' },
});
