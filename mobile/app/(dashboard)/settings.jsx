import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { fetchSystemSettings, saveSystemSettings } from '../../src/utils/api';

const DEFAULT_SETTINGS = {
  system_name: '',
  timezone: 'Africa/Nairobi',
  email_notifications: '1',
  sms_notifications: '0',
};

export default function SettingsScreen() {
  const [settings, setSettings] = useState(DEFAULT_SETTINGS);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);

  const loadSettings = useCallback(async () => {
    try {
      const response = await fetchSystemSettings();
      if (!response.success) {
        throw new Error(response.message || 'Failed to load system settings');
      }
      setSettings(response.data);
    } catch (error) {
      Alert.alert('Unable to load settings', error.message || 'Please try again.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadSettings();
  }, [loadSettings]);

  const updateSetting = (key, value) => {
    setSettings((current) => ({ ...current, [key]: value }));
  };

  const handleSave = async () => {
    setSaving(true);
    try {
      const response = await saveSystemSettings(settings);
      if (!response.success) {
        throw new Error(response.message || 'Failed to save system settings');
      }
      setSettings(response.data || settings);
      Alert.alert('Settings saved', response.message);
    } catch (error) {
      Alert.alert('Could not save settings', error.message || 'Please try again.');
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return <View style={styles.center}><ActivityIndicator size="large" color="#1A237E" /></View>;
  }

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); loadSettings(); }} />}
      keyboardShouldPersistTaps="handled"
    >
      <Text style={styles.title}>System Settings</Text>
      <Text style={styles.subtitle}>These settings are shared with the website.</Text>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>General</Text>
        <Text style={styles.label}>System name</Text>
        <TextInput
          style={styles.input}
          value={settings.system_name}
          onChangeText={(value) => updateSetting('system_name', value)}
          maxLength={150}
          placeholder="Hospital Lab Management System"
        />
        <Text style={styles.label}>Time zone</Text>
        <TextInput
          style={styles.input}
          value={settings.timezone}
          onChangeText={(value) => updateSetting('timezone', value)}
          autoCapitalize="none"
          placeholder="Africa/Nairobi"
        />
        <Text style={styles.hint}>Enter a valid IANA time zone, such as Africa/Nairobi or Africa/Kampala.</Text>
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Notifications</Text>
        <View style={styles.switchRow}>
          <View style={styles.switchCopy}>
            <Text style={styles.switchTitle}>Email notifications</Text>
            <Text style={styles.switchDescription}>Notifications for new orders</Text>
          </View>
          <Switch
            value={settings.email_notifications === '1'}
            onValueChange={(value) => updateSetting('email_notifications', value ? '1' : '0')}
            trackColor={{ false: '#CBD5E1', true: '#A5B4FC' }}
            thumbColor={settings.email_notifications === '1' ? '#1A237E' : '#F8FAFC'}
          />
        </View>
        <View style={styles.switchRow}>
          <View style={styles.switchCopy}>
            <Text style={styles.switchTitle}>SMS notifications</Text>
            <Text style={styles.switchDescription}>Notifications for urgent orders</Text>
          </View>
          <Switch
            value={settings.sms_notifications === '1'}
            onValueChange={(value) => updateSetting('sms_notifications', value ? '1' : '0')}
            trackColor={{ false: '#CBD5E1', true: '#A5B4FC' }}
            thumbColor={settings.sms_notifications === '1' ? '#1A237E' : '#F8FAFC'}
          />
        </View>
      </View>

      <TouchableOpacity style={[styles.saveButton, saving && styles.disabledButton]} disabled={saving} onPress={handleSave}>
        {saving ? <ActivityIndicator color="#fff" /> : <Text style={styles.saveButtonText}>Save settings</Text>}
      </TouchableOpacity>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { backgroundColor: '#F5F6FA', flex: 1 },
  content: { padding: 16, paddingBottom: 36 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  title: { color: '#1F2937', fontSize: 23, fontWeight: '700', marginTop: 6 },
  subtitle: { color: '#64748B', marginBottom: 18, marginTop: 5 },
  card: { backgroundColor: '#fff', borderRadius: 14, marginBottom: 14, padding: 16 },
  sectionTitle: { color: '#1F2937', fontSize: 17, fontWeight: '700', marginBottom: 8 },
  label: { color: '#334155', fontSize: 14, fontWeight: '600', marginBottom: 7, marginTop: 14 },
  input: { backgroundColor: '#fff', borderColor: '#CBD5E1', borderRadius: 10, borderWidth: 1, color: '#1F2937', minHeight: 48, paddingHorizontal: 12 },
  hint: { color: '#64748B', fontSize: 12, lineHeight: 18, marginTop: 7 },
  switchRow: { alignItems: 'center', borderBottomColor: '#E2E8F0', borderBottomWidth: 1, flexDirection: 'row', justifyContent: 'space-between', minHeight: 68 },
  switchCopy: { flex: 1, paddingRight: 12 },
  switchTitle: { color: '#334155', fontSize: 15, fontWeight: '600' },
  switchDescription: { color: '#64748B', fontSize: 12, marginTop: 3 },
  saveButton: { alignItems: 'center', backgroundColor: '#1A237E', borderRadius: 10, justifyContent: 'center', marginTop: 4, minHeight: 50 },
  disabledButton: { opacity: 0.65 },
  saveButtonText: { color: '#fff', fontSize: 16, fontWeight: '700' },
});
