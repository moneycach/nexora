import Pusher from 'pusher-js';

// Configure these values based on your Laravel .env
const PUSHER_KEY = 'your_pusher_key';
const PUSHER_CLUSTER = 'your_pusher_cluster';

const pusher = new Pusher(PUSHER_KEY, {
  cluster: PUSHER_CLUSTER,
});

export const subscribeToChannel = (channelName, eventName, callback) => {
  const channel = pusher.subscribe(channelName);
  channel.bind(eventName, callback);
  return channel;
};

export const unsubscribeFromChannel = (channelName) => {
  pusher.unsubscribe(channelName);
};

export default pusher;
