import React from 'react';
import {
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { useRouter } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';

const quickInfo = [
  { label: 'Orders', value: '24' },
  { label: 'Patients', value: '134' },
  { label: 'Results', value: '08' },
  { label: 'Reports', value: '06' },
];

export default function AppLandingScreen() {
  const router = useRouter();

  return (
    <SafeAreaView style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.container}>
        <View style={styles.heroCard}>
          <Text style={styles.kicker}>HOSPITAL LAB</Text>
          <Text style={styles.title}>Smart lab operations</Text>
          <Text style={styles.subtitle}>
            Manage patients, orders, diagnostics, and results from one connected workflow.
          </Text>

          <View style={styles.buttonStack}>
            <TouchableOpacity
              style={styles.primaryButton}
              onPress={() => router.push('/(auth)/login')}
            >
              <Text style={styles.primaryButtonText}>Login</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.secondaryButton}
              onPress={() => router.push('/(auth)/register')}
            >
              <Text style={styles.secondaryButtonText}>Create account</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.ghostButton}
              onPress={() => router.push('/(dashboard)')}
            >
              <Text style={styles.ghostButtonText}>Open dashboard</Text>
            </TouchableOpacity>
          </View>
        </View>

        <View style={styles.infoGrid}>
          {quickInfo.map((item) => (
            <View key={item.label} style={styles.infoCard}>
              <Text style={styles.infoValue}>{item.value}</Text>
              <Text style={styles.infoLabel}>{item.label}</Text>
            </View>
          ))}
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#eef4ff',
  },
  container: {
    flexGrow: 1,
    padding: 24,
    justifyContent: 'center',
  },
  heroCard: {
    backgroundColor: '#ffffff',
    borderRadius: 24,
    padding: 28,
    shadowColor: '#132a6a',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.12,
    shadowRadius: 18,
    elevation: 6,
  },
  kicker: {
    color: '#1A237E',
    fontSize: 12,
    fontWeight: '700',
    letterSpacing: 2,
    marginBottom: 10,
  },
  title: {
    color: '#0f172a',
    fontSize: 34,
    fontWeight: '800',
    lineHeight: 40,
  },
  subtitle: {
    color: '#475569',
    fontSize: 16,
    lineHeight: 24,
    marginTop: 12,
  },
  buttonStack: {
    marginTop: 26,
    gap: 12,
  },
  primaryButton: {
    backgroundColor: '#1A237E',
    borderRadius: 14,
    paddingVertical: 16,
    alignItems: 'center',
  },
  primaryButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '700',
  },
  secondaryButton: {
    backgroundColor: '#EAF1FF',
    borderRadius: 14,
    paddingVertical: 16,
    alignItems: 'center',
  },
  secondaryButtonText: {
    color: '#1A237E',
    fontSize: 16,
    fontWeight: '700',
  },
  ghostButton: {
    backgroundColor: '#fff',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#dbeafe',
    paddingVertical: 16,
    alignItems: 'center',
  },
  ghostButtonText: {
    color: '#334155',
    fontSize: 16,
    fontWeight: '700',
  },
  infoGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    marginTop: 24,
    gap: 12,
  },
  infoCard: {
    backgroundColor: '#fff',
    borderRadius: 16,
    paddingVertical: 18,
    paddingHorizontal: 14,
    width: '48%',
    alignItems: 'center',
  },
  infoValue: {
    color: '#1A237E',
    fontSize: 26,
    fontWeight: '800',
  },
  infoLabel: {
    color: '#475569',
    marginTop: 6,
    fontSize: 12,
    fontWeight: '600',
  },
});
