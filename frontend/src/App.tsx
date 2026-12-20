import styles from './App.module.css';
import { SHARED_CARD_PATH, SharedCardPage } from './shared/SharedCardPage';
import { Wizard } from './wizard/Wizard';

export function App() {
  // One extra page doesn't warrant a router: a share link opens the card, anything else the wizard.
  const sharedToken = SHARED_CARD_PATH.exec(window.location.pathname)?.[1];

  return (
    <div className={styles.app}>
      <header className={styles.header}>
        <p className={styles.brand}>Giftwell</p>
        <p className={styles.tagline}>Give to a cause in someone’s name, and send them a card.</p>
      </header>
      <main className={styles.main}>
        {sharedToken ? (
          <>
            <h1 className="visually-hidden">Your Giftwell card</h1>
            <SharedCardPage token={sharedToken} />
          </>
        ) : (
          <>
            <h1 className="visually-hidden">Send a Giftwell card</h1>
            <Wizard />
          </>
        )}
      </main>
      <footer className={styles.footer}>
        <p>All amounts are in Australian dollars.</p>
      </footer>
    </div>
  );
}
