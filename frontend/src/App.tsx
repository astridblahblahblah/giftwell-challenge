import styles from './App.module.css';
import { Wizard } from './wizard/Wizard';

export function App() {
  return (
    <div className={styles.app}>
      <header className={styles.header}>
        <p className={styles.brand}>Giftwell</p>
        <p className={styles.tagline}>Give to a cause in someone’s name, and send them a card.</p>
      </header>
      <main className={styles.main}>
        <h1 className="visually-hidden">Send a Giftwell card</h1>
        <Wizard />
      </main>
      <footer className={styles.footer}>
        <p>All amounts are in Australian dollars.</p>
      </footer>
    </div>
  );
}
