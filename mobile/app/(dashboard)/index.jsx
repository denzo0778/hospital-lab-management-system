import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  RefreshControl,
  ActivityIndicator,
} from 'react-native';
import { useAuth } from '../../src/_context/AuthContext';
import { getDashboardStats } from '../../src/_utils/api';
import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { getRolePages, getRoleTitle, normalizeRole } from '../../src/utils/roleAccess';

export default function DashboardScreen() {
  const { user } = useAuth();
  const router = useRouter();
  const role = user?.role || user?.role_name;
  const [stats, setStats] = useState({
    totalOrders: 0,
    pendingOrders: 0,
    totalPatients: 0,
    totalTests: 0,
  });
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  useEffect(() => {
    loadDashboard();
  }, []);

  const loadDashboard = async () => {
    try {
      setLoading(true);
      const response = await getDashboardStats();
      if (response.success) {
        setStats(response.data);
      }
    } catch (error) {
      console.error('Error loading dashboard:', error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    loadDashboard();
  };

  const quickLinks = getRolePages(role)
    .filter((page) => page.name !== 'index')
    .map((page, index) => ({
      ...page,
      route: `/(dashboard)/${page.name}`,
      color: ['#1A237E', '#28A745', '#17A2B8', '#FFC107', '#FF8C00', '#6F42C1'][index % 6],
    }));

  const roleStats = {
    receptionist: [
      { title: 'Pending Orders', value: stats.pendingOrders, route: 'orders' },
      { title: 'Registered Patients', value: stats.totalPatients, route: 'patients' },
      { title: 'Tests Available', value: stats.totalTests, route: 'tests' },
    ],
    technician: [
      { title: 'Pending Work', value: stats.pendingOrders, route: 'orders' },
      { title: 'Awaiting Results', value: stats.awaitingResults ?? 0, route: 'results' },
      { title: 'Tests Available', value: stats.totalTests, route: 'tests' },
    ],
    pathologist: [
      { title: 'Awaiting Results', value: stats.awaitingResults ?? 0, route: 'verify-results' },
      { title: 'Completed Orders', value: stats.completedOrders ?? 0, route: 'orders' },
    ],
    doctor: [
      { title: 'My Orders', value: stats.totalOrders, route: 'orders' },
      { title: 'Pending Orders', value: stats.pendingOrders, route: 'orders' },
    ],
    admin: [
      { title: 'Total Orders', value: stats.totalOrders, route: 'reports' },
      { title: 'Registered Patients', value: stats.totalPatients, route: 'reports' },
      { title: 'Tests Available', value: stats.totalTests, route: 'tests' },
    ],
  }[normalizeRole(role)] || [];

  const StatCard = ({ icon, title, value, color, onPress }) => (
    <TouchableOpacity style={[styles.statCard, { borderLeftColor: color }]} onPress={onPress}>
      <View style={styles.statIconContainer}>
        <Ionicons name={icon} size={28} color={color} />
      </View>
      <View style={styles.statContent}>
        <Text style={styles.statValue}>{value}</Text>
        <Text style={styles.statTitle}>{title}</Text>
      </View>
    </TouchableOpacity>
  );

  if (loading) {
    return (
      <View style={styles.loadingContainer}>
        <ActivityIndicator size="large" color="#1A237E" />
      </View>
    );
  }

  return (
    <ScrollView
      style={styles.container}
      refreshControl={
        <RefreshControl refreshing={refreshing} onRefresh={onRefresh} />
      }
    >
      <View style={styles.header}>
        <Text style={styles.welcomeText}>Welcome back,</Text>
        <Text style={styles.userName}>{user?.name || 'User'}</Text>
        <Text style={styles.roleText}>{getRoleTitle(role)}</Text>
      </View>

      <View style={styles.heroCard}>
        <Text style={styles.heroLabel}>Quick access</Text>
        <Text style={styles.heroTitle}>{getRoleTitle(role)} dashboard</Text>
        <View style={styles.quickLinkGrid}>
          {quickLinks.map((item) => (
            <TouchableOpacity
              key={item.label}
              style={[styles.quickLinkButton, { borderColor: item.color }]}
              onPress={() => router.push(item.route)}
            >
              <Ionicons name={item.icon} size={24} color={item.color} />
              <Text style={styles.quickLinkText}>{item.label}</Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>

      <View style={styles.statsGrid}>
        {roleStats.map((item, index) => (
          <StatCard
            key={item.title}
            icon={['time', 'people', 'flask', 'document-text'][index % 4]}
            title={item.title}
            value={item.value}
            color={['#1A237E', '#28A745', '#17A2B8', '#FFA500'][index % 4]}
            onPress={() => router.push(`/(dashboard)/${item.route}`)}
          />
        ))}
      </View>

      {quickLinks.length > 0 && <View style={styles.quickActions}>
        <Text style={styles.sectionTitle}>Quick Actions</Text>
        <View style={styles.actionGrid}>
          {quickLinks.map((item) => (
            <TouchableOpacity
              key={item.name}
              style={styles.actionButton}
              onPress={() => router.push(item.route)}
            >
              <Ionicons name={item.icon} size={32} color={item.color} />
              <Text style={styles.actionText}>{item.label}</Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#F5F6FA',
  },
  loadingContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  header: {
    padding: 20,
    paddingTop: 30,
    backgroundColor: '#1A237E',
  },
  welcomeText: {
    color: '#fff',
    fontSize: 16,
    opacity: 0.8,
  },
  userName: {
    color: '#fff',
    fontSize: 28,
    fontWeight: 'bold',
  },
  roleText: {
    color: '#fff',
    fontSize: 14,
    opacity: 0.7,
    marginTop: 4,
  },
  statsGrid: {
    padding: 16,
    gap: 12,
  },
  statCard: {
    backgroundColor: '#fff',
    borderRadius: 12,
    padding: 16,
    flexDirection: 'row',
    alignItems: 'center',
    borderLeftWidth: 4,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
    marginBottom: 12,
  },
  statIconContainer: {
    width: 50,
    height: 50,
    borderRadius: 25,
    backgroundColor: '#F5F6FA',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 16,
  },
  statContent: {
    flex: 1,
  },
  statValue: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#333',
  },
  statTitle: {
    fontSize: 14,
    color: '#666',
  },
  heroCard: {
    backgroundColor: '#fff',
    marginHorizontal: 16,
    marginTop: 18,
    borderRadius: 16,
    padding: 18,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.08,
    shadowRadius: 6,
  },
  heroLabel: {
    fontSize: 12,
    color: '#1A237E',
    fontWeight: '700',
    letterSpacing: 1.4,
    textTransform: 'uppercase',
  },
  heroTitle: {
    marginTop: 8,
    fontSize: 22,
    fontWeight: '700',
    color: '#1F2937',
  },
  quickLinkGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    marginTop: 18,
    gap: 10,
  },
  quickLinkButton: {
    width: '30%',
    minWidth: 96,
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderRadius: 12,
    paddingVertical: 14,
    paddingHorizontal: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  quickLinkText: {
    marginTop: 8,
    fontSize: 12,
    fontWeight: '600',
    color: '#334155',
    textAlign: 'center',
  },
  quickActions: {
    padding: 16,
  },
  sectionTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#333',
    marginBottom: 16,
  },
  actionGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
  },
  actionButton: {
    backgroundColor: '#fff',
    borderRadius: 12,
    padding: 20,
    width: '48%',
    alignItems: 'center',
    marginBottom: 12,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
  },
  actionText: {
    marginTop: 8,
    fontSize: 14,
    color: '#333',
    fontWeight: '500',
  },
});