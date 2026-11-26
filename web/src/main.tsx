import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import './styles.css';

const stats = [
  ['Pending orders', '24', 'Needs attention'],
  ['Awaiting results', '8', 'In progress'],
  ['Verified today', '42', '+12% from yesterday'],
  ['Critical results', '3', 'Review immediately']
];

function App() {
  return <main className="shell">
    <aside className="sidebar"><div className="brand"><span className="brand-mark">+</span><span>LAB / FLOW</span></div><nav><a className="active">Overview</a><a>Patients</a><a>Lab orders</a><a>Results</a><a>Billing</a></nav><div className="profile"><strong>Dr. Maya Patel</strong><span>Lab director</span></div></aside>
    <section className="content"><header><div><p className="eyebrow">THURSDAY, 28 AUGUST 2026</p><h1>Good morning, Maya.</h1><p className="muted">Here is what needs your attention today.</p></div><button className="primary">+ New lab order</button></header>
      <div className="stats">{stats.map(([label, value, note]) => <article className="stat" key={label}><span>{label}</span><strong>{value}</strong><small>{note}</small></article>)}</div>
      <section className="panel"><div className="panel-heading"><div><p className="eyebrow">WORK QUEUE</p><h2>Recent lab orders</h2></div><button className="text-button">View all orders</button></div><table><thead><tr><th>Order</th><th>Patient</th><th>Tests</th><th>Status</th></tr></thead><tbody><tr><td><strong>LO-2026-0842</strong><small>08:42 AM</small></td><td>Amelia Johnson</td><td>CBC, Lipid panel</td><td><span className="status amber">Awaiting sample</span></td></tr><tr><td><strong>LO-2026-0839</strong><small>08:16 AM</small></td><td>Samuel Okafor</td><td>HbA1c</td><td><span className="status blue">Processing</span></td></tr><tr><td><strong>LO-2026-0831</strong><small>07:54 AM</small></td><td>Elena Rodriguez</td><td>Thyroid profile</td><td><span className="status green">Verified</span></td></tr></tbody></table></section>
    </section>
  </main>;
}

createRoot(document.getElementById('root')!).render(<StrictMode><App /></StrictMode>);
