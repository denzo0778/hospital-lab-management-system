import cors from 'cors';
import 'dotenv/config';
import express from 'express';

const app = express();
const port = Number(process.env.PORT ?? 4000);

app.use(cors());
app.use(express.json());

app.get('/api/health', (_request, response) => {
  response.json({ status: 'ok', service: 'hospital-lab-api' });
});

app.get('/api/dashboard/summary', (_request, response) => {
  response.json({
    pendingOrders: 24,
    awaitingResults: 8,
    verifiedToday: 42,
    criticalResults: 3
  });
});

app.listen(port, () => {
  console.log(`Hospital Lab API listening on http://localhost:${port}`);
});
