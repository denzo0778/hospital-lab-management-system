import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { createManagedUser, fetchAdminUsers, setManagedUserActive } from '../../src/utils/api';

const EMPTY_FORM = { name: '', email: '', phone: '', password: '', role: 'technician', department_id: '' };

export default function UsersScreen() {
  const [users, setUsers] = useState([]);
  const [roles, setRoles] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [form, setForm] = useState(EMPTY_FORM);
  const [showCreateForm, setShowCreateForm] = useState(false);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);
  const [updatingUserId, setUpdatingUserId] = useState(null);

  const loadUsers = useCallback(async () => {
    try {
      const response = await fetchAdminUsers();
      if (!response.success) {
        throw new Error(response.message || 'Failed to load user accounts');
      }
      setUsers(response.data.users);
      setRoles(response.data.roles);
      setDepartments(response.data.departments);
      setForm((current) => ({
        ...current,
        role: response.data.roles.some((role) => role.role_name === current.role)
          ? current.role
          : response.data.roles.find((role) => role.role_name === 'technician')?.role_name
            || response.data.roles[0]?.role_name
            || '',
      }));
    } catch (error) {
      Alert.alert('Unable to load users', error.message || 'Please try again.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadUsers();
  }, [loadUsers]);

  const changeField = (field, value) => {
    setForm((current) => ({ ...current, [field]: value }));
  };

  const submitNewUser = async () => {
    if (!form.name.trim() || !form.email.trim() || !form.password || !form.role) {
      Alert.alert('Missing information', 'Name, email, password, and role are required.');
      return;
    }
    setSaving(true);
    try {
      const response = await createManagedUser({
        ...form,
        department_id: form.department_id || null,
      });
      if (!response.success) {
        throw new Error(response.message || 'Failed to create user account');
      }
      setShowCreateForm(false);
      setForm({
        ...EMPTY_FORM,
        role: roles.find((role) => role.role_name === 'technician')?.role_name || roles[0]?.role_name || '',
      });
      await loadUsers();
      Alert.alert('Account created', response.message || 'The account is waiting for administrator approval.');
    } catch (error) {
      Alert.alert('Could not create account', error.message || 'Please try again.');
    } finally {
      setSaving(false);
    }
  };

  const confirmStatusChange = (user) => {
    const nextStatus = !Number(user.is_active);
    Alert.alert(
      nextStatus ? 'Activate account?' : 'Deactivate account?',
      `${nextStatus ? 'Allow' : 'Stop'} ${user.name} from signing in?`,
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: nextStatus ? 'Activate' : 'Deactivate',
          style: nextStatus ? 'default' : 'destructive',
          onPress: async () => {
            setUpdatingUserId(user.user_id);
            try {
              const response = await setManagedUserActive(user.user_id, nextStatus);
              if (!response.success) {
                throw new Error(response.message || 'Failed to update account status');
              }
              await loadUsers();
            } catch (error) {
              Alert.alert('Could not update account', error.message || 'Please try again.');
            } finally {
              setUpdatingUserId(null);
            }
          },
        },
      ],
    );
  };

  const renderUser = ({ item }) => {
    const active = Boolean(Number(item.is_active));
    return (
      <View style={styles.userCard}>
        <View style={styles.userHeading}>
          <View style={styles.avatar}>
            <Text style={styles.avatarText}>{item.name?.charAt(0)?.toUpperCase() || '?'}</Text>
          </View>
          <View style={styles.userIdentity}>
            <Text style={styles.userName}>{item.name}</Text>
            <Text style={styles.userEmail}>{item.email}</Text>
          </View>
          <View style={[styles.statusBadge, active ? styles.activeBadge : styles.inactiveBadge]}>
            <Text style={[styles.statusText, active ? styles.activeText : styles.inactiveText]}>
              {active ? 'Active' : 'Inactive — approval required'}
            </Text>
          </View>
        </View>
        <View style={styles.userDetails}>
          <Text style={styles.detailText}>{item.role_name || 'No role'}</Text>
          <Text style={styles.detailText}>{item.department_name || 'No department'}</Text>
        </View>
        <TouchableOpacity
          style={[styles.statusButton, active ? styles.deactivateButton : styles.activateButton]}
          disabled={updatingUserId === item.user_id}
          onPress={() => confirmStatusChange(item)}
        >
          {updatingUserId === item.user_id
            ? <ActivityIndicator size="small" color={active ? '#B91C1C' : '#166534'} />
            : <Text style={[styles.statusButtonText, active ? styles.deactivateText : styles.activateText]}>
              {active ? 'Deactivate account' : 'Approve account'}
            </Text>}
        </TouchableOpacity>
      </View>
    );
  };

  if (loading) {
    return <View style={styles.center}><ActivityIndicator size="large" color="#1A237E" /></View>;
  }

  return (
    <View style={styles.container}>
      <FlatList
        data={users}
        keyExtractor={(item) => String(item.user_id)}
        renderItem={renderUser}
        contentContainerStyle={styles.list}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); loadUsers(); }} />
        }
        ListHeaderComponent={(
          <View style={styles.listHeader}>
            <View>
              <Text style={styles.title}>User Management</Text>
              <Text style={styles.subtitle}>{users.length} staff accounts</Text>
            </View>
            <TouchableOpacity style={styles.addButton} onPress={() => setShowCreateForm(true)}>
              <Ionicons name="person-add" size={18} color="#fff" />
              <Text style={styles.addButtonText}>Add</Text>
            </TouchableOpacity>
          </View>
        )}
        ListEmptyComponent={<Text style={styles.empty}>No staff accounts found.</Text>}
      />

      <Modal visible={showCreateForm} animationType="slide" onRequestClose={() => setShowCreateForm(false)}>
        <ScrollView style={styles.modalContainer} contentContainerStyle={styles.modalContent} keyboardShouldPersistTaps="handled">
          <View style={styles.modalHeader}>
            <Text style={styles.title}>Create staff account</Text>
            <TouchableOpacity onPress={() => setShowCreateForm(false)} accessibilityLabel="Close">
              <Ionicons name="close" size={26} color="#334155" />
            </TouchableOpacity>
          </View>
          <Text style={styles.label}>Full name *</Text>
          <TextInput style={styles.input} value={form.name} onChangeText={(value) => changeField('name', value)} autoCapitalize="words" />
          <Text style={styles.label}>Email *</Text>
          <TextInput style={styles.input} value={form.email} onChangeText={(value) => changeField('email', value)} keyboardType="email-address" autoCapitalize="none" />
          <Text style={styles.label}>Phone</Text>
          <TextInput style={styles.input} value={form.phone} onChangeText={(value) => changeField('phone', value)} keyboardType="phone-pad" />
          <Text style={styles.label}>Temporary password *</Text>
          <TextInput style={styles.input} value={form.password} onChangeText={(value) => changeField('password', value)} secureTextEntry autoCapitalize="none" />
          <Text style={styles.hint}>Use 8–72 characters with uppercase, lowercase, a number, and a symbol.</Text>

          <Text style={styles.label}>Role *</Text>
          <View style={styles.optionList}>
            {roles.map((role) => (
              <TouchableOpacity
                key={role.role_id}
                style={[styles.option, form.role === role.role_name && styles.optionSelected]}
                onPress={() => changeField('role', role.role_name)}
              >
                <Text style={[styles.optionText, form.role === role.role_name && styles.optionTextSelected]}>
                  {role.role_name.replace(/_/g, ' ')}
                </Text>
              </TouchableOpacity>
            ))}
          </View>

          <Text style={styles.label}>Department</Text>
          <View style={styles.optionList}>
            <TouchableOpacity
              style={[styles.option, !form.department_id && styles.optionSelected]}
              onPress={() => changeField('department_id', '')}
            >
              <Text style={[styles.optionText, !form.department_id && styles.optionTextSelected]}>None</Text>
            </TouchableOpacity>
            {departments.map((department) => (
              <TouchableOpacity
                key={department.department_id}
                style={[styles.option, String(form.department_id) === String(department.department_id) && styles.optionSelected]}
                onPress={() => changeField('department_id', String(department.department_id))}
              >
                <Text style={[styles.optionText, String(form.department_id) === String(department.department_id) && styles.optionTextSelected]}>
                  {department.name}
                </Text>
              </TouchableOpacity>
            ))}
          </View>

          <TouchableOpacity style={[styles.submitButton, saving && styles.disabledButton]} disabled={saving} onPress={submitNewUser}>
            {saving ? <ActivityIndicator color="#fff" /> : <Text style={styles.submitButtonText}>Create account</Text>}
          </TouchableOpacity>
        </ScrollView>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#F5F6FA' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  list: { padding: 16, flexGrow: 1 },
  listHeader: { alignItems: 'center', flexDirection: 'row', justifyContent: 'space-between', marginBottom: 16 },
  title: { color: '#1F2937', fontSize: 22, fontWeight: '700' },
  subtitle: { color: '#64748B', marginTop: 4 },
  addButton: { alignItems: 'center', backgroundColor: '#1A237E', borderRadius: 10, flexDirection: 'row', gap: 7, paddingHorizontal: 14, paddingVertical: 10 },
  addButtonText: { color: '#fff', fontWeight: '700' },
  userCard: { backgroundColor: '#fff', borderRadius: 14, marginBottom: 12, padding: 15 },
  userHeading: { alignItems: 'center', flexDirection: 'row' },
  avatar: { alignItems: 'center', backgroundColor: '#E8EAF6', borderRadius: 22, height: 44, justifyContent: 'center', width: 44 },
  avatarText: { color: '#1A237E', fontSize: 19, fontWeight: '700' },
  userIdentity: { flex: 1, marginLeft: 11 },
  userName: { color: '#1F2937', fontSize: 16, fontWeight: '700' },
  userEmail: { color: '#64748B', fontSize: 13, marginTop: 3 },
  statusBadge: { borderRadius: 20, paddingHorizontal: 9, paddingVertical: 5 },
  activeBadge: { backgroundColor: '#DCFCE7' },
  inactiveBadge: { backgroundColor: '#FEE2E2' },
  statusText: { fontSize: 11, fontWeight: '700' },
  activeText: { color: '#166534' },
  inactiveText: { color: '#B91C1C' },
  userDetails: { flexDirection: 'row', gap: 12, marginTop: 14 },
  detailText: { color: '#475569', fontSize: 13, textTransform: 'capitalize' },
  statusButton: { alignItems: 'center', borderRadius: 9, marginTop: 13, minHeight: 38, justifyContent: 'center' },
  deactivateButton: { backgroundColor: '#FEF2F2' },
  activateButton: { backgroundColor: '#F0FDF4' },
  statusButtonText: { fontSize: 13, fontWeight: '700' },
  deactivateText: { color: '#B91C1C' },
  activateText: { color: '#166534' },
  empty: { color: '#64748B', marginTop: 32, textAlign: 'center' },
  modalContainer: { backgroundColor: '#F5F6FA', flex: 1 },
  modalContent: { padding: 20, paddingBottom: 40 },
  modalHeader: { alignItems: 'center', flexDirection: 'row', justifyContent: 'space-between', marginBottom: 20, marginTop: 20 },
  label: { color: '#334155', fontSize: 14, fontWeight: '700', marginBottom: 7, marginTop: 14 },
  input: { backgroundColor: '#fff', borderColor: '#CBD5E1', borderRadius: 10, borderWidth: 1, color: '#1F2937', minHeight: 48, paddingHorizontal: 12 },
  hint: { color: '#64748B', fontSize: 12, marginTop: 6 },
  optionList: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  option: { backgroundColor: '#fff', borderColor: '#CBD5E1', borderRadius: 20, borderWidth: 1, paddingHorizontal: 12, paddingVertical: 9 },
  optionSelected: { backgroundColor: '#E8EAF6', borderColor: '#1A237E' },
  optionText: { color: '#475569', fontSize: 13, textTransform: 'capitalize' },
  optionTextSelected: { color: '#1A237E', fontWeight: '700' },
  submitButton: { alignItems: 'center', backgroundColor: '#1A237E', borderRadius: 10, justifyContent: 'center', marginTop: 28, minHeight: 50 },
  disabledButton: { opacity: 0.65 },
  submitButtonText: { color: '#fff', fontSize: 16, fontWeight: '700' },
});
