import axios from 'axios';
import { getQueuedPostRequests, getQueuedPutRequests } from './offlineQueue';
import localforage from 'localforage';

export async function syncQueuedRequests() {
  const postQueue = await getQueuedPostRequests();
  const putQueue = await getQueuedPutRequests();
  const failedPostQueue = [];
  const failedPutQueue = [];

  // -> Sync POST requests
  for (let req of postQueue) {
    try {
      await axios.post(req.url, req.data);
      console.log('Synced POST:', req);
    } catch (err) {
      console.error('POST sync failed for:', req.url, err.message);
      failedPostQueue.push(req);
    }
  }

  // -> Sync PUT requests
  for (let req of putQueue) {
    try {
      await axios.put(req.url, req.data);
      console.log('Synced PUT:', req);
    } catch (err) {
      console.error('PUT sync failed for:', req.url, err.message);
      failedPutQueue.push(req);
    }
  }

  // save failed ones back to storage
  await localforage.setItem('postQueue', failedPostQueue);
  await localforage.setItem('putQueue', failedPutQueue);
}
