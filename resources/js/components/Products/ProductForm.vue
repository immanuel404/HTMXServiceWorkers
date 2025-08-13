<template>
  <div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1>{{ isEdit ? 'Edit Product' : 'Create Product' }}</h1>
      <router-link to="/products" class="btn btn-dark">Back to Products</router-link>
    </div>
    <hr/>

    <div v-if="loading" class="text-center my-3">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>
    <div v-if="errorMessage" class="alert alert-danger">{{ errorMessage }}</div>

    <form @submit.prevent="submitForm" novalidate v-show="!loading">
      <div class="mb-3">
        <label for="code" class="form-label">Product Code</label>
        <input type="text" class="form-control" id="code" v-model="form.code" :class="{ 'is-invalid': errors.code }" required />
        <div v-if="errors.code" class="invalid-feedback">{{ errors.code[0] }}</div>
      </div>
      <div class="mb-3">
        <label for="name" class="form-label">Product Name</label>
        <input type="text" class="form-control" id="name" v-model="form.name" :class="{ 'is-invalid': errors.name }" required />
        <div v-if="errors.name" class="invalid-feedback">{{ errors.name[0] }}</div>
      </div>
      <div class="mb-3">
        <label for="price" class="form-label">Price</label>
        <input type="number" step="0.01" class="form-control" id="price" v-model.number="form.price" :class="{ 'is-invalid': errors.price }" required />
        <div v-if="errors.price" class="invalid-feedback">{{ errors.price[0] }}</div>
      </div>
      <button type="submit" class="btn btn-primary" :disabled="loading">
        {{ isEdit ? 'Update' : 'Create' }}
      </button>
    </form>
  </div>
</template>


<script setup>
import { useRoute, useRouter } from 'vue-router';
import { ref, reactive, onMounted, onBeforeUnmount } from 'vue';
import { queuePostRequest, queuePutRequest } from '../../offlineQueue';
import axios from 'axios';

const route = useRoute();
const router = useRouter();

const form = reactive({
  code: '',
  name: '',
  price: 0,
});

const errors = reactive({});
const successMessage = ref('');
const errorMessage = ref('');
const isEdit = ref(false);
const loading = ref(false);

const clearMessages = () => {
  successMessage.value = '';
  errorMessage.value = '';
  Object.keys(errors).forEach(key => delete errors[key]);
};

const fetchProduct = async (id) => {
  loading.value = true;
  try {
    const response = await axios.get(`/api/products/${id}`);
    form.code = response.data.code;
    form.name = response.data.name;
    form.price = response.data.price;
  } catch (error) {
    errorMessage.value = 'Failed to load product data.';
  } finally {
    loading.value = false;
  }
};

const submitForm = async () => {
  clearMessages();
  loading.value = true;

  // if offline - save
  if (!navigator.onLine) {
    if (isEdit.value) {
        await queuePutRequest(`/api/products/${route.params.id}`, form);
        // Reset form on create success
        form.code = ''; form.name = ''; form.price = 0;
    } else {
        await queuePostRequest('/api/products', form);
    }
    alert('Saved offline, will sync when back online.');
    loading.value = false;
    return;
  }

  try {
    if (isEdit.value) {
      const response = await axios.put(`/api/products/${route.params.id}`, form);
      successMessage.value = response.data.message || 'Product updated successfully.';
    } else {
      const response = await axios.post('/api/products', form);
      successMessage.value = response.data.message || 'Product created successfully.';
      // Reset form on create success
      form.code = ''; form.name = ''; form.price = 0;
    }
    setTimeout(() => router.push('/products'), 1500);
  } catch (error) {
    if (error.response?.status === 422) {
      Object.assign(errors, error.response.data.errors);
    } else {
      errorMessage.value = error.response?.data?.message || 'An unexpected error occurred.';
    }
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  if (route.params.id) {
    isEdit.value = true;
    fetchProduct(route.params.id);
  }
});
</script>
