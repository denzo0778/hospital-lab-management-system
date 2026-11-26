import React, { useState } from 'react';
import { ActivityIndicator, Alert, KeyboardAvoidingView, Platform, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { resetPassword } from '../../src/_utils/api';
import { isValidPassword } from '../../src/_utils/helpers';

export default function ResetPasswordScreen() {
  const router = useRouter();
  const { token } = useLocalSearchParams();
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmation, setShowConfirmation] = useState(false);
  const [isLoading, setIsLoading] = useState(false);

  const handleSubmit = async () => {
    if (!token) return Alert.alert('Error', 'No reset token provided. Please request a new link.');
    if (!isValidPassword(password)) return Alert.alert('Error', 'Password must be 8-72 characters with upper, lower, number, and special character');
    if (password !== confirmPassword) return Alert.alert('Error', 'Passwords do not match');
    setIsLoading(true);
    try {
      const result = await resetPassword({ token, password, confirm_password: confirmPassword });
      if (!result.success) {
        Alert.alert('Error', result.message);
        return;
      }
      Alert.alert('Success', result.message, [{ text: 'Go to Login', onPress: () => router.replace('/(auth)/login') }]);
    } catch (error) {
      Alert.alert('Error', error.message || 'Network error. Please try again.');
    } finally {
      setIsLoading(false);
    }
  };

  const PasswordField = ({ label, value, onChangeText, visible, onToggle }) => (
    <>
      <Text style={styles.label}>{label}</Text>
      <View style={styles.passwordRow}>
        <TextInput style={styles.passwordInput} value={value} onChangeText={onChangeText} secureTextEntry={!visible} placeholder={label} />
        <TouchableOpacity style={styles.eyeButton} onPress={onToggle} accessibilityLabel={visible ? 'Hide password' : 'Show password'}>
          <Text style={styles.eyeText}>{visible ? '◉' : '◌'}</Text>
        </TouchableOpacity>
      </View>
    </>
  );

  return (
    <KeyboardAvoidingView style={styles.container} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
      <View style={styles.card}>
        <Text style={styles.title}>Reset Password</Text>
        <Text style={styles.subtitle}>Enter your new password below</Text>
        <PasswordField label="New password" value={password} onChangeText={setPassword} visible={showPassword} onToggle={() => setShowPassword(!showPassword)} />
        <Text style={styles.requirements}>8-72 characters, upper, lower, number, and special character</Text>
        <PasswordField label="Confirm password" value={confirmPassword} onChangeText={setConfirmPassword} visible={showConfirmation} onToggle={() => setShowConfirmation(!showConfirmation)} />
        {confirmPassword.length > 0 && password !== confirmPassword && <Text style={styles.errorText}>Passwords do not match.</Text>}
        <TouchableOpacity style={styles.primaryButton} onPress={handleSubmit} disabled={isLoading}>
          {isLoading ? <ActivityIndicator color="#fff" /> : <Text style={styles.primaryButtonText}>Reset Password</Text>}
        </TouchableOpacity>
        <TouchableOpacity style={styles.linkButton} onPress={() => router.replace('/(auth)/login')}><Text style={styles.linkText}>Back to Login</Text></TouchableOpacity>
      </View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#F5F6FA', justifyContent: 'center', padding: 24 },
  card: { backgroundColor: '#fff', borderRadius: 20, padding: 28, elevation: 4 },
  title: { color: '#1A237E', fontSize: 28, fontWeight: '700', textAlign: 'center' },
  subtitle: { color: '#666', fontSize: 14, textAlign: 'center', marginTop: 8, marginBottom: 24 },
  label: { color: '#333', fontSize: 14, fontWeight: '600', marginBottom: 8, marginTop: 12 },
  passwordRow: { alignItems: 'center', borderColor: '#E0E0E0', borderRadius: 12, borderWidth: 1, flexDirection: 'row' },
  passwordInput: { flex: 1, fontSize: 16, padding: 15 },
  eyeButton: { padding: 14 },
  eyeText: { color: '#1A237E', fontSize: 22 },
  requirements: { color: '#666', fontSize: 12, marginTop: 6 },
  errorText: { color: '#DC3545', fontSize: 12, marginTop: 6 },
  primaryButton: { alignItems: 'center', backgroundColor: '#1A237E', borderRadius: 12, marginTop: 24, padding: 16 },
  primaryButtonText: { color: '#fff', fontSize: 16, fontWeight: '700' },
  linkButton: { alignItems: 'center', marginTop: 20 },
  linkText: { color: '#1A237E', fontSize: 14, fontWeight: '600' },
});
