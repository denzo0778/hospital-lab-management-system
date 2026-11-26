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
  Modal,
  ScrollView,
  Alert,
} from 'react-native';
import { useAuth } from '../../src/context/AuthContext';
import { fetchOrders, createOrder, fetchPatients, fetchTests, cancelOrder } from '../../src/utils/api';
import { formatCurrency, formatDate, getStatusColor, getStatusLabel } from '../../src/utils/helpers';
import { Ionicons } from '@expo/vector-icons';
import { normalizeRole } from '../../src/utils/roleAccess';

export default function OrdersScreen() {
  const { user } = useAuth();
  const canCreateOrders = ['doctor', 'receptionist'].includes(normalizeRole(user?.role || user?.role_name));
  const canCancelOrders = ['admin', 'doctor', 'receptionist'].includes(normalizeRole(user?.role || user?.role_name));
  const [orders, setOrders] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [filterStatus, setFilterStatus] = useState('all');
  const [modalVisible, setModalVisible] = useState(false);
  const [patients, setPatients] = useState([]);
  const [tests, setTests] = useState([]);
  const [newOrder, setNewOrder] = useState({
    patient_id: '',
    urgency: 'routine',
    tests: [],
  });

  useEffect(() => {
    loadOrders();
    loadPatients();
    loadTests();
  }, []);

  const loadOrders = async () => {
    try {
      setLoading(true);
      const response = await fetchOrders({ status: filterStatus });
      if (response.success) {
        setOrders(response.data);
      }
    } catch (error) {
      console.error('Error loading orders:', error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const loadPatients = async () => {
    try {
      const response = await fetchPatients();
      if (response.success) {
        setPatients(response.data);
      }
    } catch (error) {
      console.error('Error loading patients:', error);
    }
  };

  const loadTests = async () => {
    try {
      const response = await fetchTests();
      if (response.success) {
        setTests(response.data);
      }
    } catch (error) {
      console.error('Error loading tests:', error);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    loadOrders();
  };

  const handleCreateOrder = async () => {
    if (!newOrder.patient_id || newOrder.tests.length === 0) {
      Alert.alert('Error', 'Please select a patient and at least one test');
      return;
    }

    try {
      const response = await createOrder(newOrder);
      if (response.success) {
        Alert.alert('Success', 'Order created successfully');
        setModalVisible(false);
        setNewOrder({ patient_id: '', urgency: 'routine', tests: [] });
        loadOrders();
      } else {
        Alert.alert('Error', response.message);
      }
    } catch (error) {
      Alert.alert('Error', 'Failed to create order');
    }
  };

  const filteredOrders = orders.filter(order =>
    order.patient_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
    order.order_id?.toString().includes(searchQuery)
  );

  const handleCancelOrder = (order) => {
    Alert.alert(
      'Cancel Order',
      `Cancel order #${order.order_id}?`,
      [
        { text: 'No', style: 'cancel' },
        {
          text: 'Cancel Order',
          style: 'destructive',
          onPress: async () => {
            try {
              const response = await cancelOrder(order.order_id, 'Cancelled from mobile app');
              if (response.success) {
                Alert.alert('Success', response.message);
                loadOrders();
              } else {
                Alert.alert('Error', response.message);
              }
            } catch (error) {
              Alert.alert('Error', error.message || 'Failed to cancel order');
            }
          },
        },
      ]
    );
  };

  const renderOrderItem = ({ item }) => (
    <TouchableOpacity style={styles.orderCard}>
      <View style={styles.orderHeader}>
        <Text style={styles.orderId}>Order #{item.order_id}</Text>
        <View style={[styles.statusBadge, { backgroundColor: getStatusColor(item.status) }]}>
          <Text style={styles.statusText}>{getStatusLabel(item.status)}</Text>
        </View>
      </View>
      <View style={styles.orderBody}>
        <View style={styles.orderInfo}>
          <Ionicons name="person" size={16} color="#666" />
          <Text style={styles.orderInfoText}>{item.patient_name}</Text>
        </View>
        <View style={styles.orderInfo}>
          <Ionicons name="flask" size={16} color="#666" />
          <Text style={styles.orderInfoText}>{item.test_count || 0} tests</Text>
        </View>
        <View style={styles.orderInfo}>
          <Ionicons name="calendar" size={16} color="#666" />
          <Text style={styles.orderInfoText}>{formatDate(item.order_date)}</Text>
        </View>
        <View style={styles.orderInfo}>
          <Ionicons name="flag" size={16} color={item.urgency === 'urgent' ? '#DC3545' : '#28A745'} />
          <Text style={[styles.orderInfoText, { color: item.urgency === 'urgent' ? '#DC3545' : '#28A745' }]}>
            {item.urgency.charAt(0).toUpperCase() + item.urgency.slice(1)}
          </Text>
        </View>
      </View>
      {canCancelOrders && !['completed', 'cancelled'].includes(item.status) && (
        <TouchableOpacity
          style={styles.cancelButton}
          onPress={() => handleCancelOrder(item)}
        >
          <Text style={styles.cancelButtonText}>Cancel Order</Text>
        </TouchableOpacity>
      )}
    </TouchableOpacity>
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
      <View style={styles.header}>
        <View style={styles.searchContainer}>
          <Ionicons name="search" size={20} color="#666" style={styles.searchIcon} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search orders..."
            value={searchQuery}
            onChangeText={setSearchQuery}
          />
        </View>
        {canCreateOrders && <TouchableOpacity style={styles.addButton} onPress={() => setModalVisible(true)}>
          <Ionicons name="add" size={24} color="#fff" />
        </TouchableOpacity>}
      </View>

      <View style={styles.filterTabs}>
        {['all', 'pending', 'sample_collected', 'in_progress', 'completed'].map((status) => (
          <TouchableOpacity
            key={status}
            style={[styles.filterTab, filterStatus === status && styles.filterTabActive]}
            onPress={() => {
              setFilterStatus(status);
              loadOrders();
            }}
          >
            <Text style={[styles.filterTabText, filterStatus === status && styles.filterTabTextActive]}>
              {getStatusLabel(status)}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      <FlatList
        data={filteredOrders}
        renderItem={renderOrderItem}
        keyExtractor={(item) => item.order_id.toString()}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Ionicons name="document-text" size={60} color="#ddd" />
            <Text style={styles.emptyText}>No orders found</Text>
          </View>
        }
      />

      {canCreateOrders && <Modal
        animationType="slide"
        transparent={true}
        visible={modalVisible}
        onRequestClose={() => setModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalContent}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Create New Order</Text>
              <TouchableOpacity onPress={() => setModalVisible(false)}>
                <Ionicons name="close" size={24} color="#333" />
              </TouchableOpacity>
            </View>
            <ScrollView>
              <Text style={styles.modalLabel}>Select Patient</Text>
              <View style={styles.pickerContainer}>
                {patients.map((patient) => (
                  <TouchableOpacity
                    key={patient.patient_id}
                    style={[
                      styles.optionButton,
                      newOrder.patient_id === patient.patient_id && styles.optionButtonActive,
                    ]}
                    onPress={() => setNewOrder({ ...newOrder, patient_id: patient.patient_id })}
                  >
                    <Text
                      style={[
                        styles.optionText,
                        newOrder.patient_id === patient.patient_id && styles.optionTextActive,
                      ]}
                    >
                      {patient.full_name}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.modalLabel}>Urgency</Text>
              <View style={styles.urgencyContainer}>
                {['routine', 'urgent'].map((urgency) => (
                  <TouchableOpacity
                    key={urgency}
                    style={[
                      styles.urgencyButton,
                      newOrder.urgency === urgency && styles.urgencyButtonActive,
                    ]}
                    onPress={() => setNewOrder({ ...newOrder, urgency })}
                  >
                    <Text
                      style={[
                        styles.urgencyText,
                        newOrder.urgency === urgency && styles.urgencyTextActive,
                      ]}
                    >
                      {urgency.charAt(0).toUpperCase() + urgency.slice(1)}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.modalLabel}>Select Tests</Text>
              {tests.map((test) => (
                <TouchableOpacity
                  key={test.test_id}
                  style={[
                    styles.testCheckbox,
                    newOrder.tests.includes(test.test_id) && styles.testCheckboxActive,
                  ]}
                  onPress={() => {
                    const tests = newOrder.tests.includes(test.test_id)
                      ? newOrder.tests.filter(id => id !== test.test_id)
                      : [...newOrder.tests, test.test_id];
                    setNewOrder({ ...newOrder, tests });
                  }}
                >
                  <Ionicons
                    name={newOrder.tests.includes(test.test_id) ? 'checkbox' : 'square-outline'}
                    size={24}
                    color={newOrder.tests.includes(test.test_id) ? '#1A237E' : '#999'}
                  />
                  <View style={styles.testInfo}>
                    <Text style={styles.testName}>{test.test_name}</Text>
                    <Text style={styles.testPrice}>{formatCurrency(test.price)}</Text>
                  </View>
                </TouchableOpacity>
              ))}

              <TouchableOpacity style={styles.createOrderButton} onPress={handleCreateOrder}>
                <Text style={styles.createOrderButtonText}>Create Order</Text>
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>}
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
  header: {
    flexDirection: 'row',
    padding: 16,
    backgroundColor: '#fff',
    borderBottomWidth: 1,
    borderBottomColor: '#E0E0E0',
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
  filterButton: {
    marginLeft: 12,
    padding: 10,
    backgroundColor: '#F5F6FA',
    borderRadius: 8,
  },
  addButton: {
    marginLeft: 12,
    padding: 10,
    backgroundColor: '#1A237E',
    borderRadius: 8,
    justifyContent: 'center',
    alignItems: 'center',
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
  orderCard: {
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
  cancelButton: {
    marginTop: 12,
    alignSelf: 'flex-end',
    backgroundColor: '#DC3545',
    borderRadius: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  cancelButtonText: {
    color: '#FFF',
    fontWeight: 'bold',
  },
  orderHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  orderId: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#333',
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
  orderBody: {
    gap: 6,
  },
  orderInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  orderInfoText: {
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
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.5)',
    justifyContent: 'flex-end',
  },
  modalContent: {
    backgroundColor: '#fff',
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    padding: 20,
    maxHeight: '80%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 20,
  },
  modalTitle: {
    fontSize: 20,
    fontWeight: 'bold',
    color: '#333',
  },
  modalLabel: {
    fontSize: 16,
    fontWeight: '600',
    color: '#333',
    marginBottom: 8,
    marginTop: 12,
  },
  pickerContainer: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  optionButton: {
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#E0E0E0',
    marginBottom: 8,
  },
  optionButtonActive: {
    backgroundColor: '#1A237E',
    borderColor: '#1A237E',
  },
  optionText: {
    color: '#666',
  },
  optionTextActive: {
    color: '#fff',
  },
  urgencyContainer: {
    flexDirection: 'row',
    gap: 12,
  },
  urgencyButton: {
    flex: 1,
    padding: 12,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#E0E0E0',
    alignItems: 'center',
  },
  urgencyButtonActive: {
    backgroundColor: '#1A237E',
    borderColor: '#1A237E',
  },
  urgencyText: {
    color: '#666',
  },
  urgencyTextActive: {
    color: '#fff',
  },
  testCheckbox: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F6FA',
  },
  testCheckboxActive: {
    backgroundColor: '#F5F6FA',
  },
  testInfo: {
    flex: 1,
    marginLeft: 12,
  },
  testName: {
    fontSize: 14,
    color: '#333',
  },
  testPrice: {
    fontSize: 12,
    color: '#666',
  },
  createOrderButton: {
    backgroundColor: '#1A237E',
    borderRadius: 12,
    padding: 16,
    alignItems: 'center',
    marginTop: 20,
    marginBottom: 30,
  },
  createOrderButtonText: {
    color: '#fff',
    fontSize: 18,
    fontWeight: 'bold',
  },
});