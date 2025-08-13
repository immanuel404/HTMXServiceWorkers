import localforage from 'localforage';

localforage.config({ name: 'offlineQueue' });

// -> create new product
export async function queuePostRequest(url, data) {
  const plainData = JSON.parse(JSON.stringify(data));
  const queue = (await localforage.getItem('postQueue')) || [];
  queue.push({ url, data: plainData, createdAt: Date.now() });
  await localforage.setItem('postQueue', queue);
}
export async function getQueuedPostRequests() {
  return (await localforage.getItem('postQueue')) || [];
}

// -> update product
export async function queuePutRequest(url, data) {
  const plainData = JSON.parse(JSON.stringify(data));
  const queue = (await localforage.getItem('putQueue')) || [];
  queue.push({ url, data: plainData, createdAt: Date.now() });
  await localforage.setItem('putQueue', queue);
}
export async function getQueuedPutRequests() {
  return (await localforage.getItem('putQueue')) || [];
}
