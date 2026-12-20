import { useId, useState, type FormEvent } from 'react';
import { TextField } from '../../components/Field';
import Button from '../../components/legacy/Button';
import {
  calculateTip,
  calculateTotal,
  formatMoney,
  formatMoneyShort,
  MAX_DONATION,
  MIN_DONATION,
  parseAmount,
  PRESET_AMOUNTS,
  TIP_PERCENTAGES,
  type TipPercentage,
} from '../../lib/money';
import { hasErrors, isEmail, type FieldErrors } from '../../lib/validation';
import type { Campaign } from '../../types/models';
import type { DonationDraft } from '../state';
import { StepLayout } from '../StepLayout';
import styles from './DonationStep.module.css';

type AmountChoice = number | 'custom';

type DonationField = 'amount' | 'donorName' | 'donorEmail';

interface DonationStepProps {
  campaign: Campaign;
  initialValues: DonationDraft;
  onBack: () => void;
  onChosen: (donation: DonationDraft) => void;
}

function initialChoice(amount: number | null): AmountChoice {
  if (amount === null) return PRESET_AMOUNTS[1];
  return (PRESET_AMOUNTS as readonly number[]).includes(amount) ? amount : 'custom';
}

export function DonationStep({ campaign, initialValues, onBack, onChosen }: DonationStepProps) {
  const customId = useId();
  const [choice, setChoice] = useState<AmountChoice>(initialChoice(initialValues.amount));
  const [customInput, setCustomInput] = useState(
    choice === 'custom' && initialValues.amount !== null ? String(initialValues.amount) : '',
  );
  const [tipPercentage, setTipPercentage] = useState<TipPercentage>(initialValues.tipPercentage);
  const [donorName, setDonorName] = useState(initialValues.donorName);
  const [donorEmail, setDonorEmail] = useState(initialValues.donorEmail);
  const [errors, setErrors] = useState<FieldErrors<DonationField>>({});

  const amount = choice === 'custom' ? parseAmount(customInput) : choice;
  const tip = amount === null ? 0 : calculateTip(amount, tipPercentage);
  const total = amount === null ? 0 : calculateTotal(amount, tip);

  function validate(): FieldErrors<DonationField> {
    const next: FieldErrors<DonationField> = {};

    if (amount === null) {
      next.amount = 'Enter an amount in dollars, like 20 or 20.50.';
    } else if (amount < MIN_DONATION || amount > MAX_DONATION) {
      next.amount = `Enter an amount between ${formatMoneyShort(MIN_DONATION)} and ${formatMoneyShort(MAX_DONATION)}.`;
    }
    if (!donorName.trim()) next.donorName = 'Enter your name.';
    if (!isEmail(donorEmail)) next.donorEmail = 'Enter a valid email address.';

    return next;
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const nextErrors = validate();
    setErrors(nextErrors);

    if (!hasErrors(nextErrors) && amount !== null) {
      onChosen({
        amount,
        tipPercentage,
        donorName: donorName.trim(),
        donorEmail: donorEmail.trim(),
      });
    }
  }

  return (
    <form onSubmit={handleSubmit} noValidate>
      <StepLayout
        title="Your donation"
        description={
          <>
            How much would you like to give to <strong>{campaign.title}</strong>?
          </>
        }
        actions={
          <>
            <Button variant="secondary" onClick={onBack}>
              Back
            </Button>
            <Button type="submit" variant="primary" label="Next: review and pay" />
          </>
        }
      >
        <fieldset className={styles.group}>
          <legend className={styles.legend}>Amount</legend>
          <div className={styles.options}>
            {PRESET_AMOUNTS.map((preset) => (
              <label key={preset} className={styles.option}>
                <input
                  type="radio"
                  name="amount"
                  checked={choice === preset}
                  onChange={() => setChoice(preset)}
                />
                <span>{formatMoneyShort(preset)}</span>
              </label>
            ))}
            <label className={styles.option}>
              <input
                type="radio"
                name="amount"
                checked={choice === 'custom'}
                onChange={() => setChoice('custom')}
              />
              <span>Other</span>
            </label>
          </div>
          {choice === 'custom' ? (
            <div className={styles.custom}>
              <label htmlFor={customId} className="visually-hidden">
                Other amount in dollars
              </label>
              <span className={styles.prefix} aria-hidden="true">
                $
              </span>
              <input
                id={customId}
                className={styles.customInput}
                inputMode="decimal"
                autoComplete="off"
                placeholder="0.00"
                value={customInput}
                aria-invalid={errors.amount ? true : undefined}
                aria-describedby={errors.amount ? `${customId}-error` : undefined}
                onChange={(event) => setCustomInput(event.target.value)}
              />
            </div>
          ) : null}
          {errors.amount ? (
            <p id={`${customId}-error`} className={styles.error}>
              {errors.amount}
            </p>
          ) : null}
        </fieldset>

        <fieldset className={styles.group}>
          <legend className={styles.legend}>Add a tip for Giftwell?</legend>
          <p className={styles.hint}>
            Giftwell is free for campaigns. Tips cover card processing and keep the service running.
          </p>
          <div className={styles.options}>
            {TIP_PERCENTAGES.map((percentage) => (
              <label key={percentage} className={styles.option}>
                <input
                  type="radio"
                  name="tip"
                  checked={tipPercentage === percentage}
                  onChange={() => setTipPercentage(percentage)}
                />
                <span>{percentage === 0 ? 'No tip' : `${percentage}%`}</span>
              </label>
            ))}
          </div>
        </fieldset>

        <TextField
          label="Your name"
          autoComplete="name"
          value={donorName}
          onChange={(event) => setDonorName(event.target.value)}
          error={errors.donorName}
        />
        <TextField
          label="Your email"
          type="email"
          autoComplete="email"
          hint="We’ll only use this to contact you about your donation."
          value={donorEmail}
          onChange={(event) => setDonorEmail(event.target.value)}
          error={errors.donorEmail}
        />

        <dl className={styles.breakdown} aria-live="polite">
          <div>
            <dt>Donation</dt>
            <dd>{formatMoney(amount ?? 0)}</dd>
          </div>
          <div>
            <dt>Tip</dt>
            <dd>{formatMoney(tip)}</dd>
          </div>
          <div className={styles.total}>
            <dt>Total</dt>
            <dd>{formatMoney(total)}</dd>
          </div>
        </dl>
      </StepLayout>
    </form>
  );
}
