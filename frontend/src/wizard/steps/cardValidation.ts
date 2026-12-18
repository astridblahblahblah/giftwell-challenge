import { isEmail, type FieldErrors } from '../../lib/validation';
import type { CardInput } from '../../types/models';

export const MESSAGE_MAX_LENGTH = 500;

export type CardField = keyof CardInput;

export function validateCard(values: CardInput): FieldErrors<CardField> {
  const errors: FieldErrors<CardField> = {};

  if (!values.recipient_name.trim()) errors.recipient_name = 'Enter the recipient’s name.';
  if (!values.recipient_email.trim()) {
    errors.recipient_email = 'Enter the recipient’s email address.';
  } else if (!isEmail(values.recipient_email)) {
    errors.recipient_email = 'Enter a valid email address, like name@example.com.';
  }
  if (!values.message.trim()) {
    errors.message = 'Write a short message for the card.';
  } else if (values.message.length > MESSAGE_MAX_LENGTH) {
    errors.message = `Keep your message to ${MESSAGE_MAX_LENGTH} characters or fewer.`;
  }
  if (!values.sender_name.trim()) errors.sender_name = 'Enter your name.';
  if (values.sender_email && !isEmail(values.sender_email)) {
    errors.sender_email = 'Enter a valid email address, or leave this blank.';
  }

  return errors;
}
