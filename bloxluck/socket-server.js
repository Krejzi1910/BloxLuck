const express = require('express');
const http = require('http');
const { Server } = require('socket.io');
const axios = require('axios');

const app = express();
app.use(express.json());

const server = http.createServer(app);
const io = new Server(server, {
  cors: {
    origin: "http://localhost",
    methods: ["GET", "POST"],
    credentials: true,
    allowedHeaders: ["Content-Type"],
    exposedHeaders: ["Content-Type"],
    preflightContinue: false,
    optionsSuccessStatus: 204
  },
  allowEIO3: true
});

const SECRET_KEY = "f52bb4db1980c4b7563bc56568ed331cdf06e69a";

app.post('/send/:userId', (req, res) => {
  console.log('POST /send/:userId called');
  console.log('Headers:', req.headers);
  console.log('Body:', req.body);

  const secretKey = req.headers['secretkey'];
  if (secretKey !== SECRET_KEY) {
    return res.status(403).json({ error: 'Forbidden: Invalid SecretKey' });
  }

  const userId = req.params.userId;
  const { event, data } = req.body;

  if (!event) {
    return res.status(400).json({ error: 'Bad Request: Missing event' });
  }

  if (userId === 'all') {
    io.emit(event, data);
  } else {
    // Emit event to specific user socket if connected
    const socket = io.sockets.sockets.get(userId);
    if (socket) {
      socket.emit(event, data);
    } else {
      // If socket not found by id, emit to all as fallback
      io.emit(event, data);
    }
  }

  res.json({ success: true });
});

const chatHistory = [];

async function fetchChatHistory() {
  try {
    const response = await axios.get('http://localhost/bloxluck/php/get_chat_history.php');
    if (response.data && Array.isArray(response.data)) {
      return response.data;
    }
  } catch (error) {
    console.error('Error fetching chat history:', error);
  }
  return [];
}

io.on('connection', async (socket) => {
  console.log('a user connected:', socket.id);

  // Fetch last 15 chat messages from PHP backend
  const history = await fetchChatHistory();
  socket.emit('chat history', history);

  // Emit updated user count to all clients on new connection
  const userCount = io.engine.clientsCount;
  io.emit('count users', userCount);

  socket.on('coinflip', (data) => {
    console.log('coinflip event received:', data);
    // Simple coin flip logic: 0 or 1
    const result = Math.random() < 0.5 ? 'heads' : 'tails';
    io.emit('coinflipResult', { result, user: data.user });
  });

  socket.on('chat message', async (msg) => {
    console.log('chat message received:', msg);
    // Save chat message to database via PHP backend
    try {
      await axios.post('http://localhost/bloxluck/php/save_chat_message.php', msg);
    } catch (error) {
      console.error('Error saving chat message:', error);
    }
    io.emit('chat message', msg);
  });

  socket.on('disconnect', (reason) => {
    console.log(`user disconnected: ${socket.id}, reason: ${reason}`);
    // Emit updated user count to all clients on disconnection
    const userCount = io.engine.clientsCount;
    io.emit('count users', userCount);
  });

  socket.on('count users', () => {
    console.log('Received count users event from client:', socket.id);
    const userCount = io.engine.clientsCount;
    console.log('Emitting count users event with count:', userCount);
    socket.emit('count users', userCount);
  });

  socket.on('error', (error) => {
    console.log(`socket error: ${error}`);
  });
});

const PORT = 4000;
server.listen(PORT, () => {
  console.log(`Socket.io server running on port ${PORT}`);
});
