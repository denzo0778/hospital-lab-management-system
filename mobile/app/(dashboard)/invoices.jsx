import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  StyleSheet,
  FlatList,
  TouchableOpacity,
  RefreshControl,
  ActivityIndicator,
  TextInput,
} from 'react-native';
import { fetchInvoices, updateInvoicePayment } from '../../src/utils/api';
import { formatCurrency, formatDate, getStatusColor, getStatusLabel } from '../../src/utils/helpers';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../../src/context/AuthContext';
import { normalizeRole } from '../../src/utils/roleAccess';
import { Alert } from 'react-native';

export default function InvoicesScreen() {
  const { user } = useAuth();
  const canUpdatePayment = ['admin', 'receptionist'].includes(normalizeRole(user?.role || user?.role_name));
  const [invoices, setInvoices] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [filterStatus, setFilterStatus] = useState('all');

  useEffect(() => {
    loadInvoices();
  }, []);

  const loadInvoices = async () => {
    try {
      setLoading(true);
      const response = await fetchInvoices();
      if (response.success) {
        setInvoices(response.data);
      }
    } catch (error) {
      console.error('Error loading invoices:', error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    loadInvoices();
  };

  const filteredInvoices = invoices.filter(invoice => {
    const matchesSearch = invoice.patient_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
      invoice.invoice_id?.toString().includes(searchQuery);
    const matchesStatus = filterStatus === 'all' || invoice.payment_status === filterStatus;
    return matchesSearch && matchesStatus;
  });

  const getTotalStats = () => {
    const total = invoices.reduce((sum, inv) => sum + parseFloat(inv.total_amount || 0), 0);
    const paid = invoices
      .filter(inv => inv.payment_status === 'paid')
      .reduce((sum, inv) => sum + parseFloat(inv.total_amount || 0), 0);
    const unpaid = invoices
      .filter(inv => inv.payment_status === 'unpaid')
      .reduce((sum, inv) => sum + parseFloat(inv.total_amount || 0), 0);
    return { total, paid, unpaid };
  };

  const stats = getTotalStats();

  const handleMarkPaid = (invoice) => {
    Alert.alert('Confirm Payment', `Mark invoice #${invoice.invoice_id} as paid?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Mark Paid',
        onPress: async () => {
          try {
            const response = await updateInvoicePayment(invoice.invoice_id, invoice.total_amount, 'paid');
            if (response.success) {
              Alert.alert('Success', response.message);
              loadInvoices();
            } else {
              Alert.alert('Error', response.message);
            }
          } catch (error) {
            Alert.alert('Error', error.message || 'Failed to update payment');
          }
        },
      },
    ]);
  };

  const renderInvoiceItem = ({ item }) => (
    <View style={styles.invoiceCard}>
      <View style={styles.invoiceHeader}>
        <View>
          <Text style={styles.invoiceId}>Invoice #{item.invoice_id}</Text>
          <Text style={styles.patientName}>{item.patient_name}</Text>
        </View>
        <View style={[styles.statusBadge, { backgroundColor: getStatusColor(item.payment_status) }]}>
          <Text style={styles.statusText}>{getStatusLabel(item.payment_status)}</Text>
        </View>
      </View>
      <View style={styles.invoiceBody}>
        <View style={styles.invoiceInfo}>
          <Ionicons name="cash" size={16} color="#666" />
          <Text style={styles.invoiceAmount}>{formatCurrency(item.total_amount)}</Text>
        </View>
        <View style={styles.invoiceInfo}>
          <Ionicons name="calendar" size={16} color="#666" />
          <Text style={styles.invoiceDate}>{formatDate(item.created_at)}</Text>
        </View>
        <View style={styles.invoiceInfo}>
          <Ionicons name="document-text" size={16} color="#666" />
          <Text style={styles.invoiceOrder}>Order #{item.order_id}</Text>
        </View>
      </View>
      {canUpdatePayment && item.payment_status !== 'paid' && (
        <TouchableOpacity style={styles.payButton} onPress={() => handleMarkPaid(item)}>
          <Text style={styles.payButtonText}>Mark Paid</Text>
        </TouchableOpacity>
      )}
    </View>
  );

  if (loading && !refreshing) {
    return (
      <View style={styles.loadingContainer}>
        <ActivityIndicator size="large" color="#1A237E" />
      </View>
    );
  }

  return (
    <View style={styles.container}>
      <View style={styles.statsContainer}>
        <View style={styles.statCard}>
          <Text style={styles.statValue}>{formatCurrency(stats.total)}</Text>
          <Text style={styles.statLabel}>Total Revenue</Text>
        </View>
        <View style={styles.statCard}>
          <Text style={[styles.statValue, { color: '#28A745' }]}>
            {formatCurrency(stats.paid)}
          </Text>
          <Text style={styles.statLabel}>Paid</Text>
        </View>
        <View style={styles.statCard}>
          <Text style={[styles.statValue, { color: '#DC3545' }]}>
            {formatCurrency(stats.unpaid)}
          </Text>
          <Text style={styles.statLabel}>Unpaid</Text>
        </View>
      </View>

      <View style={styles.header}>
        <View style={styles.searchContainer}>
          <Ionicons name="search" size={20} color="#666" style={styles.searchIcon} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search invoices..."
            value={searchQuery}
            onChangeText={setSearchQuery}
          />
        </View>
      </View>

      <View style={styles.filterTabs}>
        {['all', 'unpaid', 'paid', 'partial'].map((status) => (
          <TouchableOpacity
            key={status}
            style={[styles.filterTab, filterStatus === status && styles.filterTabActive]}
            onPress={() => setFilterStatus(status)}
          >
            <Text style={[styles.filterTabText, filterStatus === status && styles.filterTabTextActive]}>
              {getStatusLabel(status)}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      <FlatList
        data={filteredInvoices}
        renderItem={renderInvoiceItem}
        keyExtractor={(item) => item.invoice_id.toString()}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Ionicons name="receipt" size={60} color="#ddd" />
            <Text style={styles.emptyText}>No invoices found</Text>
          </View>
        }
      />
    </View>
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
  statsContainer: {
    flexDirection: 'row',
    padding: 16,
    backgroundColor: '#fff',
    gap: 12,
  },
  statCard: {
    flex: 1,
    backgroundColor: '#F5F6FA',
    borderRadius: 8,
    padding: 12,
    alignItems: 'center',
  },
  statValue: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#1A237E',
  },
  statLabel: {
    fontSize: 12,
    color: '#666',
    marginTop: 4,
  },
  header: {
    flexDirection: 'row',
    padding: 16,
    backgroundColor: '#fff',
    borderTopWidth: 1,
    borderTopColor: '#E0E0E0',
  },
  searchContainer: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F5F6FA',
    borderRadius: 8,
    paddingHorizontal: 12,
  },
  searchIcon: {
    marginRight: 8,
  },
  searchInput: {
    flex: 1,
    paddingVertical: 10,
    fontSize: 16,
  },
  filterTabs: {
    flexDirection: 'row',
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: '#fff',
    borderBottomWidth: 1,
    borderBottomColor: '#E0E0E0',
  },
  filterTab: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    marginRight: 8,
    borderRadius: 16,
    backgroundColor: '#F5F6FA',
  },
  filterTabActive: {
    backgroundColor: '#1A237E',
  },
  filterTabText: {
    fontSize: 12,
    color: '#666',
  },
  filterTabTextActive: {
    color: '#fff',
  },
  listContent: {
    padding: 16,
    paddingBottom: 80,
  },
  invoiceCard: {
    backgroundColor: '#fff',
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
  },
  payButton: {
    marginTop: 12,
    alignSelf: 'flex-end',
    backgroundColor: '#28A745',
    borderRadius: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  payButtonText: {
    color: '#FFF',
    fontWeight: 'bold',
  },
  invoiceHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginBottom: 12,
  },
  invoiceId: {
    fontSize: 14,
    fontWeight: 'bold',
    color: '#333',
  },
  patientName: {
    fontSize: 16,
    color: '#666',
  },
  statusBadge: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 12,
  },
  statusText: {
    color: '#fff',
    fontSize: 12,
    fontWeight: '600',
  },
  invoiceBody: {
    gap: 6,
  },
  invoiceInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  invoiceAmount: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#1A237E',
  },
  invoiceDate: {
    fontSize: 14,
    color: '#666',
  },
  invoiceOrder: {
    fontSize: 14,
    color: '#666',
  },
  emptyContainer: {
    alignItems: 'center',
    paddingVertical: 60,
  },
  emptyText: {
    fontSize: 16,
    color: '#999',
    marginTop: 12,
  },
});