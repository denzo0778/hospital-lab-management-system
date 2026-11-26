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
import { fetchPatients, createPatient } from '../../src/utils/api';
import { formatDate, calculateAge } from '../../src/utils/helpers';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../../src/context/AuthContext';
import { normalizeRole } from '../../src/utils/roleAccess';

export default function PatientsScreen() {
  const { user } = useAuth();
  const canRegisterPatients = normalizeRole(user?.role || user?.role_name) === 'receptionist';
  const [patients, setPatients] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [modalVisible, setModalVisible] = useState(false);
  const [savingPatient, setSavingPatient] = useState(false);
  const [newPatient, setNewPatient] = useState({
    full_name: '',
    dob: '',
    gender: 'M',
    phone: '',
    address: '',
  });

  useEffect(() => {
    loadPatients();
  }, []);

  const loadPatients = async () => {
    try {
      setLoading(true);
      const response = await fetchPatients();
      if (response.success) {
        setPatients(response.data);
      }
    } catch (error) {
      console.error('Error loading patients:', error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    loadPatients();
  };

  const handleAddPatient = async () => {
    if (!newPatient.full_name.trim()) {
      Alert.alert('Error', 'Please enter patient name');
      return;
    }

    setSavingPatient(true);
    try {
      const response = await createPatient({
        ...newPatient,
        full_name: newPatient.full_name.trim(),
        dob: newPatient.dob.trim() || null,
        phone: newPatient.phone.trim(),
        address: newPatient.address.trim(),
      });
      if (!response.success) {
        throw new Error(response.message || 'Failed to register patient');
      }
      setModalVisible(false);
      setNewPatient({ full_name: '', dob: '', gender: 'M', phone: '', address: '' });
      await loadPatients();
      Alert.alert('Patient registered', 'Patient details have been saved.');
    } catch (error) {
      Alert.alert('Registration failed', error.message || 'Unable to register patient. Please try again.');
    } finally {
      setSavingPatient(false);
    }
  };

  const filteredPatients = patients.filter(patient =>
    patient.full_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
    patient.phone?.includes(searchQuery)
  );

  const renderPatientItem = ({ item }) => (
    <TouchableOpacity style={styles.patientCard}>
      <View style={styles.patientAvatar}>
        <Text style={styles.avatarText}>{item.full_name?.charAt(0) || 'P'}</Text>
      </View>
      <View style={styles.patientInfo}>
        <Text style={styles.patientName}>{item.full_name}</Text>
        <View style={styles.patientDetails}>
          <Text style={styles.patientDetail}>Age: {calculateAge(item.dob)}</Text>
          <Text style={styles.patientDetail}>Gender: {item.gender}</Text>
          <Text style={styles.patientDetail}>Phone: {item.phone || 'N/A'}</Text>
        </View>
        <Text style={styles.registeredDate}>Registered: {formatDate(item.registered_at)}</Text>
      </View>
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
            placeholder="Search patients..."
            value={searchQuery}
            onChangeText={setSearchQuery}
          />
        </View>
        {canRegisterPatients && <TouchableOpacity
          style={styles.addButton}
          onPress={() => setModalVisible(true)}
          accessibilityRole="button"
          accessibilityLabel="Register patient"
        >
          <Ionicons name="person-add" size={18} color="#fff" />
          <Text style={styles.addButtonText}>Register Patient</Text>
        </TouchableOpacity>}
      </View>

      <FlatList
        data={filteredPatients}
        renderItem={renderPatientItem}
        keyExtractor={(item) => item.patient_id.toString()}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Ionicons name="people" size={60} color="#ddd" />
            <Text style={styles.emptyText}>No patients found</Text>
          </View>
        }
      />

      {canRegisterPatients && <Modal
        animationType="slide"
        transparent={true}
        visible={modalVisible}
        onRequestClose={() => setModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalContent}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Register Patient</Text>
              <TouchableOpacity onPress={() => setModalVisible(false)}>
                <Ionicons name="close" size={24} color="#333" />
              </TouchableOpacity>
            </View>
            <ScrollView>
              <Text style={styles.modalLabel}>Full Name *</Text>
              <TextInput
                style={styles.modalInput}
                placeholder="Enter full name"
                value={newPatient.full_name}
                onChangeText={(text) => setNewPatient({ ...newPatient, full_name: text })}
              />

              <Text style={styles.modalLabel}>Date of Birth</Text>
              <TextInput
                style={styles.modalInput}
                placeholder="YYYY-MM-DD"
                value={newPatient.dob}
                onChangeText={(text) => setNewPatient({ ...newPatient, dob: text })}
              />

              <Text style={styles.modalLabel}>Gender</Text>
              <View style={styles.genderContainer}>
                {['M', 'F', 'Other'].map((gender) => (
                  <TouchableOpacity
                    key={gender}
                    style={[
                      styles.genderButton,
                      newPatient.gender === gender && styles.genderButtonActive,
                    ]}
                    onPress={() => setNewPatient({ ...newPatient, gender })}
                  >
                    <Text
                      style={[
                        styles.genderText,
                        newPatient.gender === gender && styles.genderTextActive,
                      ]}
                    >
                      {gender}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.modalLabel}>Phone</Text>
              <TextInput
                style={styles.modalInput}
                placeholder="Enter phone number"
                value={newPatient.phone}
                onChangeText={(text) => setNewPatient({ ...newPatient, phone: text })}
                keyboardType="phone-pad"
              />

              <Text style={styles.modalLabel}>Address</Text>
              <TextInput
                style={[styles.modalInput, styles.textArea]}
                placeholder="Enter address"
                value={newPatient.address}
                onChangeText={(text) => setNewPatient({ ...newPatient, address: text })}
                multiline
                numberOfLines={3}
              />

              <TouchableOpacity
                style={[styles.addPatientButton, savingPatient && styles.addPatientButtonDisabled]}
                onPress={handleAddPatient}
                disabled={savingPatient}
              >
                {savingPatient
                  ? <ActivityIndicator color="#fff" />
                  : <Text style={styles.addPatientButtonText}>Register Patient</Text>}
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
  addButton: {
    marginLeft: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    backgroundColor: '#1A237E',
    borderRadius: 8,
    flexDirection: 'row',
    gap: 7,
    justifyContent: 'center',
    alignItems: 'center',
  },
  addButtonText: {
    color: '#fff',
    fontSize: 13,
    fontWeight: '700',
  },
  listContent: {
    padding: 16,
    paddingBottom: 80,
  },
  patientCard: {
    flexDirection: 'row',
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
  patientAvatar: {
    width: 50,
    height: 50,
    borderRadius: 25,
    backgroundColor: '#1A237E',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 16,
  },
  avatarText: {
    color: '#fff',
    fontSize: 20,
    fontWeight: 'bold',
  },
  patientInfo: {
    flex: 1,
  },
  patientName: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#333',
  },
  patientDetails: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginTop: 4,
  },
  patientDetail: {
    fontSize: 12,
    color: '#666',
    backgroundColor: '#F5F6FA',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 4,
  },
  registeredDate: {
    fontSize: 12,
    color: '#999',
    marginTop: 4,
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
  modalInput: {
    backgroundColor: '#F5F6FA',
    borderRadius: 8,
    padding: 12,
    fontSize: 16,
    borderWidth: 1,
    borderColor: '#E0E0E0',
  },
  textArea: {
    height: 80,
    textAlignVertical: 'top',
  },
  genderContainer: {
    flexDirection: 'row',
    gap: 12,
  },
  genderButton: {
    flex: 1,
    padding: 12,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#E0E0E0',
    alignItems: 'center',
  },
  genderButtonActive: {
    backgroundColor: '#1A237E',
    borderColor: '#1A237E',
  },
  genderText: {
    color: '#666',
  },
  genderTextActive: {
    color: '#fff',
  },
  addPatientButton: {
    backgroundColor: '#1A237E',
    borderRadius: 12,
    padding: 16,
    alignItems: 'center',
    marginTop: 20,
    marginBottom: 30,
  },
  addPatientButtonDisabled: {
    opacity: 0.65,
  },
  addPatientButtonText: {
    color: '#fff',
    fontSize: 18,
    fontWeight: 'bold',
  },
});