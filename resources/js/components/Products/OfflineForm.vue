<template>
  <div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Offline Mode - Queued Data</h3>
      <router-link to="/products" class="btn btn-dark">Back to Products</router-link>
    </div>
    <hr/>

    <div v-if="postRequests.length > 0" class="mt-4">
      <h4>POST Requests</h4>
      <table class="table table-striped table-bordered">
        <thead>
          <tr>
            <th>URL</th>
            <th>Data</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(request, index) in postRequests" :key="request.createdAt">
            <td>{{ request.url }}</td>
            <td>{{ JSON.stringify(request.data) }}</td>
            <td>
              <button @click="deleteFromQueue('postQueue', index)" class="btn btn-danger btn-sm">X</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="putRequests.length > 0" class="mt-4">
      <h4>PUT Requests</h4>
      <table class="table table-striped table-bordered">
        <thead>
          <tr>
            <th>URL</th>
            <th>Data</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(request, index) in putRequests" :key="request.createdAt">
            <td>{{ request.url }}</td>
            <td>{{ JSON.stringify(request.data) }}</td>
            <td>
              <button @click="deleteFromQueue('putQueue', index)" class="btn btn-danger btn-sm">X</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="postRequests.length === 0 && putRequests.length === 0" class="alert alert-info mt-4">
      No queued requests found.
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { getQueuedPostRequests, getQueuedPutRequests } from '../../offlineQueue';
import localforage from 'localforage';

const postRequests = ref([]);
const putRequests = ref([]);

// fetch the queued requests
const fetchQueuedRequests = async () => {
  postRequests.value = await getQueuedPostRequests();
  putRequests.value = await getQueuedPutRequests();
};

// delete a request from the queue
const deleteFromQueue = async (queueKey, index) => {
  let queue = [];
  if (queueKey === 'postQueue') {
    queue = postRequests.value;
  } else if (queueKey === 'putQueue') {
    queue = putRequests.value;
  }

  if (index > -1) {
    queue.splice(index, 1);
    const plainQueue = JSON.parse(JSON.stringify(queue));
    await localforage.setItem(queueKey, plainQueue);
    // Refresh the lists
    await fetchQueuedRequests();
  }
};

onMounted(() => {
  fetchQueuedRequests();
});
</script>
