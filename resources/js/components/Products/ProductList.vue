<template>
  <div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1>Products</h1>
      <div>
        <router-link to="/" class="btn btn-outline-primary mx-1">Home</router-link>
        <router-link to="/products/offline" class="btn btn-outline-primary mx-1">Offline</router-link>
        <router-link to="/products/create" class="btn btn-primary mx-1">Create New Product</router-link>
      </div>
    </div>

    <div v-if="loading" class="text-center my-3">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>
    <hr/>

    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>
    <div v-if="errorMessage" class="alert alert-danger">{{ errorMessage }}</div>

    <table class="table table-striped table-hover table-bordered align-middle" v-show="!loading">
      <thead class="table-primary">
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Price</th>
          <th width="200px">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="product in products" :key="product.id">
          <td>{{ product.code }}</td>
          <td>{{ product.name }}</td>
          <td>${{ product.price }}</td>
          <td>
            <router-link :to="`/products/${product.id}/edit`" class="btn btn-outline-primary btn-sm me-2">Edit</router-link>
            <button
              @click="deleteProduct(product.id)"
              class="btn btn-dark btn-sm"
              :disabled="loading"
            >
              Delete
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const products = ref([]);
const loading = ref(false);
const successMessage = ref('');
const errorMessage = ref('');

const fetchProducts = async () => {
  loading.value = true;
  try {
    const response = await axios.get('/api/products');
    products.value = response.data;
  } catch (error) {
    errorMessage.value = 'Failed to load products.';
  } finally {
    loading.value = false;
  }
};

const deleteProduct = async (id) => {
  if (!confirm('Are you sure you want to delete this product?')) return;

  loading.value = true;
  successMessage.value = '';
  errorMessage.value = '';
  try {
    const response = await axios.delete(`/api/products/${id}`);
    successMessage.value = response.data.message;
    await fetchProducts();
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Failed to delete the product.';
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchProducts();
});
</script>
