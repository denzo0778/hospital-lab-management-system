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
import { fetchTests } from '../../src/utils/api';
import { formatCurrency } from '../../src/utils/helpers';
import { Ionicons } from '@expo/vector-icons';

export default function TestsScreen() {
  const [tests, setTests] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedDepartment, setSelectedDepartment] = useState('all');

  useEffect(() => {
    loadTests();
  }, []);

  const loadTests = async () => {
    try {
      setLoading(true);
      const response = await fetchTests();
      if (response.success) {
        setTests(response.data);
      }
    } catch (error) {
      console.error('Error loading tests:', error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    loadTests();
  };

  const departments = ['all', ...new Set(tests.map(test => test.department_name))];

  const filteredTests = tests.filter(test => {
    const matchesSearch = test.test_name?.toLowerCase().includes(searchQuery.toLowerCase());
    const matchesDepartment = selectedDepartment === 'all' || test.department_name === selectedDepartment;
    return matchesSearch && matchesDepartment;
  });

  const renderTestItem = ({ item }) => (
    <View style={styles.testCard}>
      <View style={styles.testHeader}>
        <Text style={styles.testName}>{item.test_name}</Text>
        <Text style={styles.testPrice}>{formatCurrency(item.price)}</Text>
      </View>
      <View style={styles.testDetails}>
        <View style={styles.testDetail}>
          <Ionicons name="business" size={14} color="#666" />
          <Text style={styles.testDetailText}>{item.department_name}</Text>
        </View>
        <View style={styles.testDetail}>
          <Ionicons name="beaker" size={14} color="#666" />
          <Text style={styles.testDetailText}>{item.sample_type_name}</Text>
        </View>
        {item.normal_range_min && item.normal_range_max && (
          <View style={styles.testDetail}>
            <Ionicons name="stats-chart" size={14} color="#666" />
            <Text style={styles.testDetailText}>
              Normal: {item.normal_range_min} - {item.normal_range_max} {item.unit}
            </Text>
          </View>
        )}
        <View style={styles.testDetail}>
          <Ionicons name="time" size={14} color="#666" />
          <Text style={styles.testDetailText}>{item.turnaround_hours}h turnaround</Text>
        </View>
      </View>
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
      <View style={styles.header}>
        <View style={styles.searchContainer}>
          <Ionicons name="search" size={20} color="#666" style={styles.searchIcon} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search tests..."
            value={searchQuery}
            onChangeText={setSearchQuery}
          />
        </View>
      </View>

      <View style={styles.departmentTabs}>
        {departments.map((dept) => (
          <TouchableOpacity
            key={dept}
            style={[styles.deptTab, selectedDepartment === dept && styles.deptTabActive]}
            onPress={() => setSelectedDepartment(dept)}
          >
            <Text style={[styles.deptTabText, selectedDepartment === dept && styles.deptTabTextActive]}>
              {dept === 'all' ? 'All' : dept}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      <FlatList
        data={filteredTests}
        renderItem={renderTestItem}
        keyExtractor={(item) => item.test_id.toString()}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Ionicons name="flask" size={60} color="#ddd" />
            <Text style={styles.emptyText}>No tests found</Text>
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
  departmentTabs: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    padding: 12,
    backgroundColor: '#fff',
    borderBottomWidth: 1,
    borderBottomColor: '#E0E0E0',
    gap: 8,
  },
  deptTab: {
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: 16,
    backgroundColor: '#F5F6FA',
  },
  deptTabActive: {
    backgroundColor: '#1A237E',
  },
  deptTabText: {
    fontSize: 12,
    color: '#666',
  },
  deptTabTextActive: {
    color: '#fff',
  },
  listContent: {
    padding: 16,
    paddingBottom: 80,
  },
  testCard: {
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
  testHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  testName: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#333',
    flex: 1,
  },
  testPrice: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#1A237E',
  },
  testDetails: {
    gap: 6,
  },
  testDetail: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  testDetailText: {
    fontSize: 13,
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