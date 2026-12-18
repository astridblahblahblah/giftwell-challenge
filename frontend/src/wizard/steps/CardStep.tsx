import { useState, type FormEvent } from 'react';
import { ApiError } from '../../api/client';
import { createCard, updateCard } from '../../api/cards';
import { CardPreview } from '../../components/CardPreview';
import { TextAreaField, TextField } from '../../components/Field';
import { InlineError } from '../../components/InlineError';
import Button from '../../components/legacy/Button';
import { DESIGN_LABELS } from '../../lib/designs';
import { hasErrors, type FieldErrors } from '../../lib/validation';
import { CARD_DESIGNS, type Card, type CardInput } from '../../types/models';
import { StepLayout } from '../StepLayout';
import { MESSAGE_MAX_LENGTH, validateCard, type CardField } from './cardValidation';
import styles from './CardStep.module.css';

interface CardStepProps {
  cardId: number | null;
  initialValues: CardInput;
  onSaved: (card: Card) => void;
}

export function CardStep({ cardId, initialValues, onSaved }: CardStepProps) {
  const [values, setValues] = useState<CardInput>(initialValues);
  const [errors, setErrors] = useState<FieldErrors<CardField>>({});
  const [saving, setSaving] = useState(false);
  const [requestError, setRequestError] = useState<string | null>(null);

  function update<Field extends CardField>(field: Field, value: CardInput[Field]) {
    setValues((current) => ({ ...current, [field]: value }));
    setErrors((current) => ({ ...current, [field]: undefined }));
  }

  async function save() {
    const clientErrors = validateCard(values);
    setErrors(clientErrors);
    setRequestError(null);

    if (hasErrors(clientErrors)) {
      return;
    }

    setSaving(true);

    try {
      const payload: CardInput = { ...values, sender_email: values.sender_email || null };
      const card = cardId === null ? await createCard(payload) : await updateCard(cardId, payload);
      onSaved(card);
    } catch (error) {
      if (error instanceof ApiError && error.isValidationError) {
        setErrors({
          recipient_name: error.fieldError('recipient_name'),
          recipient_email: error.fieldError('recipient_email'),
          design: error.fieldError('design'),
          message: error.fieldError('message'),
          sender_name: error.fieldError('sender_name'),
          sender_email: error.fieldError('sender_email'),
        });
      } else {
        setRequestError(error instanceof ApiError ? error.message : 'We couldn’t save your card.');
      }
    } finally {
      setSaving(false);
    }
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    void save();
  }

  return (
    <form onSubmit={handleSubmit} noValidate>
      <StepLayout
        title="Write your card"
        description="Choose a design and write a message. We’ll email the card once your donation goes through."
        actions={
          <Button
            type="submit"
            variant="primary"
            isLoading={saving}
            loadingText="Saving…"
            label="Next: choose a campaign"
          />
        }
      >
        <div className={styles.columns}>
          <div className={styles.fields}>
            <TextField
              label="Recipient’s name"
              autoComplete="off"
              value={values.recipient_name}
              onChange={(event) => update('recipient_name', event.target.value)}
              error={errors.recipient_name}
            />
            <TextField
              label="Recipient’s email"
              type="email"
              autoComplete="off"
              value={values.recipient_email}
              onChange={(event) => update('recipient_email', event.target.value)}
              error={errors.recipient_email}
            />

            <fieldset className={styles.designs}>
              <legend className={styles.legend}>Design</legend>
              {CARD_DESIGNS.map((design) => (
                <label key={design} className={styles.design}>
                  <input
                    type="radio"
                    name="design"
                    value={design}
                    checked={values.design === design}
                    onChange={() => update('design', design)}
                  />
                  <span className={`${styles.swatch} ${styles[design]}`} aria-hidden="true" />
                  <span>{DESIGN_LABELS[design]}</span>
                </label>
              ))}
              {errors.design ? <p className={styles.error}>{errors.design}</p> : null}
            </fieldset>

            <TextAreaField
              label="Message"
              value={values.message}
              maxLength={MESSAGE_MAX_LENGTH}
              onChange={(event) => update('message', event.target.value)}
              hint={`${values.message.length}/${MESSAGE_MAX_LENGTH} characters`}
              error={errors.message}
            />
            <TextField
              label="Your name"
              autoComplete="name"
              value={values.sender_name}
              onChange={(event) => update('sender_name', event.target.value)}
              error={errors.sender_name}
            />
            <TextField
              label="Your email"
              type="email"
              autoComplete="email"
              optional
              hint="So the recipient can reply to say thanks."
              value={values.sender_email ?? ''}
              onChange={(event) => update('sender_email', event.target.value)}
              error={errors.sender_email}
            />
          </div>

          <div className={styles.preview}>
            <CardPreview
              design={values.design}
              recipientName={values.recipient_name}
              message={values.message}
              senderName={values.sender_name}
            />
          </div>
        </div>

        {requestError ? <InlineError message={requestError} onRetry={() => void save()} /> : null}
      </StepLayout>
    </form>
  );
}
