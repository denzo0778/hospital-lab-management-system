import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  RefreshControl,
  ActivityIndicator,
  Dimensions,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../../src/_context/AuthContext';
import { getDashboardStats, fetchOrders, fetchInvoices } from '../../src/utils/api';
import { formatCurrency, formatDate } from '../../src/utils/helpers';
import { normalizeRole } from '../../src/utils/roleAccess';

const { width } = Dimensions.get('window');

export default function ReportsScreen() {
  const { user } = useAuth();
  const role = normalizeRole(user?.role || user?.role_name);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [stats, setStats] = useState({
    totalOrders: 0,
    pendingOrders: 0,
    completedOrders: 0,
    totalPatients: 0,
    totalTests: 0,
    totalRevenue: 0,
    paidRevenue: 0,
    unpaidRevenue: 0,
  });
  const [recentOrders, setRecentOrders] = useState([]);
  const [period, setPeriod] = useState('today');

  useEffect(() => {
    loadReports();
  }, [period]);

  const loadReports = async () => {
    try {
      setLoading(true);
      const [statsRes, ordersRes, invoicesRes] = await Promise.all([
        getDashboardStats(),
        ['doctor', 'receptionist', 'technician', 'pathologist'].includes(role)
          ? fetchOrders({ limit: 10 })
          : Promise.resolve({ success: true, data: [] }),
        ['admin', 'receptionist'].includes(role)
          ? fetchInvoices()
          : Promise.resolve({ success: true, data: [] }),
      ]);

      if (statsRes.success) {
        setStats(statsRes.data);
      }

      if (ordersRes.success) {
        setRecentOrders(ordersRes.data);
      }

      if (invoicesRes.success) {
        const total = invoicesRes.data.reduce((sum, inv) => sum + parseFloat(inv.total_amount || 0), 0);
        const paid = invoicesRes.data
          .filter(inv => inv.payment_status === 'paid')
          .reduce((sum, inv) => sum + parseFloat(inv.total_amount || 0), 0);
        const unpaid = invoicesRes.data
          .filter(inv => inv.payment_status === 'unpaid')
          .reduce((sum, inv) => sum + parseFloat(inv.total_amount || 0), 0);
        
        setStats(prev => ({
          ...prev,
          totalRevenue: total,
          paidRevenue: paid,
          unpaidRevenue: unpaid,
        }));
      }
    } catch (error) {
      console.error('Error loading reports:', error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    loadReports();
  };

  const StatCard = ({ icon, title, value, color, subtitle }) => (
    <View style={styles.statCard}>
      <View style={[styles.statIcon, { backgroundColor: color + '20' }]}>
        <Ionicons name={icon} size={24} color={color} />
      </View>
      <View style={styles.statContent}>
        <Text style={styles.statValue}>{value}</Text>
        <Text style={styles.statTitle}>{title}</Text>
        {subtitle && <Text style={styles.statSubtitle}>{subtitle}</Text>}
      </View>
    </View>
  );

  const getPeriodStats = () => {
    const labels = {
      today: 'Today',
      week: 'This Week',
      month: 'This Month',
    };
    return labels[period] || 'Today';
  };

  if (loading && !refreshing) {
    return (
      <View style={styles.loadingContainer}>
        <ActivityIndicator size="large" color="#1A237E" />
      </View>
    );
  }

  return (
    <ScrollView
      style={styles.container}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      <View style={styles.header}>
        <Text style={styles.title}>Reports</Text>
        <Text style={styles.subtitle}>{getPeriodStats()} Overview</Text>
      </View>

      <View style={styles.periodContainer}>
        {['today', 'week', 'month'].map((p) => (
          <TouchableOpacity
            key={p}
            style={[styles.periodButton, period === p && styles.periodButtonActive]}
            onPress={() => setPeriod(p)}
          >
            <Text style={[styles.periodText, period === p && styles.periodTextActive]}>
              {p.charAt(0).toUpperCase() + p.slice(1)}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      <View style={styles.statsGrid}>
        <StatCard
          icon="document-text"
          title="Total Orders"
          value={stats.totalOrders}
          color="#1A237E"
        />
        <StatCard
          icon="time"
          title="Pending"
          value={stats.pendingOrders}
          color="#FFA500"
        />
        <StatCard
          icon="checkmark-circle"
          title="Completed"
          value={stats.completedOrders || 0}
          color="#28A745"
        />
        <StatCard
          icon="people"
          title="Patients"
          value={stats.totalPatients}
          color="#17A2B8"
        />
        <StatCard
          icon="flask"
          title="Tests Available"
          value={stats.totalTests}
          color="#6C757D"
        />
        <StatCard
          icon="cash"
          title="Total Revenue"
          value={formatCurrency(stats.totalRevenue)}
          color="#1A237E"
          subtitle={`Paid: ${formatCurrency(stats.paidRevenue)}`}
        />
      </View>

      <View style={styles.revenueSection}>
        <Text style={styles.sectionTitle}>Revenue Breakdown</Text>
        <View style={styles.revenueRow}>
          <View style={styles.revenueItem}>
            <View style={[styles.revenueDot, { backgroundColor: '#28A745' }]} />
            <Text style={styles.revenueLabel}>Paid</Text>
            <Text style={styles.revenueAmount}>{formatCurrency(stats.paidRevenue)}</Text>
          </View>
          <View style={styles.revenueItem}>
            <View style={[styles.revenueDot, { backgroundColor: '#DC3545' }]} />
            <Text style={styles.revenueLabel}>Unpaid</Text>
            <Text style={styles.revenueAmount}>{formatCurrency(stats.unpaidRevenue)}</Text>
          </View>
          <View style={styles.revenueItem}>
            <View style={[styles.revenueDot, { backgroundColor: '#1A237E' }]} />
            <Text style={styles.revenueLabel}>Total</Text>
            <Text style={[styles.revenueAmount, { fontWeight: 'bold' }]}>
              {formatCurrency(stats.totalRevenue)}
            </Text>
          </View>
        </View>
      </View>

      <View style={styles.recentSection}>
        <Text style={styles.sectionTitle}>Recent Orders</Text>
        {recentOrders.slice(0, 5).map((order, index) => (
          <View key={index} style={styles.recentOrder}>
            <View style={styles.recentOrderHeader}>
              <Text style={styles.recentOrderId}>#{order.order_id}</Text>
              <Text style={styles.recentOrderPatient}>{order.patient_name}</Text>
            </View>
            <View style={styles.recentOrderFooter}>
              <Text style={styles.recentOrderDate}>{formatDate(order.order_date)}</Text>
              <View style={[styles.recentStatusBadge, { backgroundColor: 
                order.status === 'completed' ? '#28A745' :
                order.status === 'pending' ? '#FFA500' :
                order.status === 'in_progress' ? '#17A2B8' : '#6C757D'
              }]}>
                <Text style={styles.recentStatusText}>{order.status}</Text>
              </View>
            </View>
          </View>
        ))}
        {recentOrders.length === 0 && (
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyText}>No recent orders</Text>
          </View>
        )}
      </View>

      <View style={styles.footer}>
        <Text style={styles.footerText}>Report generated on {new Date().toLocaleString()}</Text>
      </View>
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
    backgroundColor: '#1A237E',
    paddingTop: 40,
  },
  title: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#fff',
  },
  subtitle: {
    fontSize: 14,
    color: '#fff',
    opacity: 0.8,
    marginTop: 4,
  },
  periodContainer: {
    flexDirection: 'row',
    padding: 16,
    backgroundColor: '#fff',
    justifyContent: 'center',
    gap: 12,
  },
  periodButton: {
    paddingHorizontal: 20,
    paddingVertical: 8,
    borderRadius: 20,
    backgroundColor: '#F5F6FA',
  },
  periodButtonActive: {
    backgroundColor: '#1A237E',
  },
  periodText: {
    fontSize: 14,
    color: '#666',
  },
  periodTextActive: {
    color: '#fff',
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
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
  },
  statIcon: {
    width: 50,
    height: 50,
    borderRadius: 25,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 16,
  },
  statContent: {
    flex: 1,
  },
  statValue: {
    fontSize: 22,
    fontWeight: 'bold',
    color: '#333',
  },
  statTitle: {
    fontSize: 14,
    color: '#666',
  },
  statSubtitle: {
    fontSize: 12,
    color: '#999',
    marginTop: 2,
  },
  revenueSection: {
    backgroundColor: '#fff',
    marginHorizontal: 16,
    marginTop: 8,
    borderRadius: 12,
    padding: 16,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
  },
  sectionTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#333',
    marginBottom: 16,
  },
  revenueRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  revenueItem: {
    alignItems: 'center',
    flex: 1,
  },
  revenueDot: {
    width: 12,
    height: 12,
    borderRadius: 6,
    marginBottom: 4,
  },
  revenueLabel: {
    fontSize: 12,
    color: '#666',
  },
  revenueAmount: {
    fontSize: 16,
    color: '#333',
    marginTop: 2,
  },
  recentSection: {
    backgroundColor: '#fff',
    margin: 16,
    marginTop: 8,
    borderRadius: 12,
    padding: 16,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
  },
  recentOrder: {
    borderBottomWidth: 1,
    borderBottomColor: '#F5F6FA',
    paddingVertical: 12,
  },
  recentOrderHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  recentOrderId: {
    fontSize: 14,
    fontWeight: 'bold',
    color: '#333',
  },
  recentOrderPatient: {
    fontSize: 14,
    color: '#666',
  },
  recentOrderFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 4,
  },
  recentOrderDate: {
    fontSize: 12,
    color: '#999',
  },
  recentStatusBadge: {
    paddingHorizontal: 10,
    paddingVertical: 3,
    borderRadius: 12,
  },
  recentStatusText: {
    color: '#fff',
    fontSize: 10,
    fontWeight: '600',
    textTransform: 'capitalize',
  },
  emptyContainer: {
    paddingVertical: 20,
    alignItems: 'center',
  },
  emptyText: {
    color: '#999',
    fontSize: 14,
  },
  footer: {
    padding: 20,
    alignItems: 'center',
  },
  footerText: {
    fontSize: 12,
    color: '#999',
  },
});