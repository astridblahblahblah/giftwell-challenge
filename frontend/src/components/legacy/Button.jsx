import PropTypes from 'prop-types';
import { useRef } from 'react';
import './Button.css';

const VARIANTS = ['primary', 'secondary', 'ghost', 'danger', 'link'];

// Colour names from the first version of the button, before variants existed.
const COLOR_TO_VARIANT = {
  blue: 'primary',
  teal: 'primary',
  grey: 'secondary',
  gray: 'secondary',
  white: 'ghost',
  red: 'danger',
};

const SIZE_ALIASES = { small: 'sm', medium: 'md', large: 'lg' };

const DOUBLE_CLICK_WINDOW_MS = 300;

let lastClickAt = 0;

function track(eventName, data) {
  if (!eventName || typeof window === 'undefined') return;
  try {
    if (window.analytics && typeof window.analytics.track === 'function') {
      window.analytics.track(eventName, data || {});
    }
  } catch (e) {
    // analytics must never break the UI
  }
}

function Spinner() {
  return <span className="gw-btn__spinner" aria-hidden="true" />;
}

function Button(props) {
  const {
    variant,
    color,
    size = 'md',
    isLoading,
    loading,
    loadingText,
    disabled,
    isDisabled,
    onClick,
    onPress,
    type = 'button',
    href,
    target,
    as,
    icon,
    iconLeft,
    iconRight,
    fullWidth,
    block,
    className,
    style,
    label,
    children,
    confirm,
    preventDoubleClick = false,
    debounceMs = 0,
    trackEvent,
    trackingData,
    ...rest
  } = props;

  const debounceTimer = useRef(null);

  const resolvedVariant =
    variant && VARIANTS.indexOf(variant) !== -1
      ? variant
      : (color && COLOR_TO_VARIANT[color]) || 'primary';
  const resolvedSize = SIZE_ALIASES[size] || size;
  const isBusy = Boolean(isLoading || loading);

  let isInactive = Boolean(disabled || isDisabled);
  if (isBusy) {
    // Stay focusable while loading so screen readers announce the new label.
    isInactive = Boolean(isDisabled);
  }

  const handler = onClick || onPress;
  const content = children != null ? children : label;
  const leadingIcon = iconLeft || icon;

  function run(event) {
    track(trackEvent, trackingData);
    if (handler) handler(event);
  }

  function handleClick(event) {
    if (isInactive) {
      event.preventDefault();
      return;
    }

    if (preventDoubleClick) {
      const now = Date.now();
      if (now - lastClickAt < DOUBLE_CLICK_WINDOW_MS) {
        event.preventDefault();
        return;
      }
      lastClickAt = now;
    }

    if (confirm && !window.confirm(confirm)) {
      event.preventDefault();
      return;
    }

    if (debounceMs > 0) {
      if (event && event.persist) event.persist();
      clearTimeout(debounceTimer.current);
      debounceTimer.current = setTimeout(() => run(event), debounceMs);
      return;
    }

    run(event);
  }

  const classes = [
    'gw-btn',
    'gw-btn--' + resolvedVariant,
    'gw-btn--' + resolvedSize,
    fullWidth || block ? 'gw-btn--block' : '',
    isBusy ? 'gw-btn--loading' : '',
    className || '',
  ]
    .filter(Boolean)
    .join(' ');

  const inner = (
    <>
      {isBusy ? (
        <Spinner />
      ) : leadingIcon ? (
        <span className="gw-btn__icon">{leadingIcon}</span>
      ) : null}
      <span className="gw-btn__label">{isBusy && loadingText ? loadingText : content}</span>
      {!isBusy && iconRight ? <span className="gw-btn__icon">{iconRight}</span> : null}
    </>
  );

  if (href || as === 'a') {
    return (
      <a
        href={isInactive ? undefined : href}
        target={target}
        rel={target === '_blank' ? 'noopener noreferrer' : undefined}
        className={classes}
        style={style}
        aria-disabled={isInactive || undefined}
        aria-busy={isBusy || undefined}
        onClick={handleClick}
        {...rest}
      >
        {inner}
      </a>
    );
  }

  return (
    <button
      type={type}
      className={classes}
      style={style}
      disabled={isInactive}
      aria-busy={isBusy || undefined}
      onClick={handleClick}
      {...rest}
    >
      {inner}
    </button>
  );
}

Button.propTypes = {
  variant: PropTypes.oneOf(VARIANTS),
  color: PropTypes.oneOf(Object.keys(COLOR_TO_VARIANT)),
  size: PropTypes.oneOf(['sm', 'md', 'lg', 'small', 'medium', 'large']),
  isLoading: PropTypes.bool,
  loading: PropTypes.bool,
  loadingText: PropTypes.node,
  disabled: PropTypes.bool,
  isDisabled: PropTypes.bool,
  onClick: PropTypes.func,
  onPress: PropTypes.func,
  type: PropTypes.oneOf(['button', 'submit', 'reset']),
  href: PropTypes.string,
  target: PropTypes.string,
  as: PropTypes.oneOf(['button', 'a']),
  icon: PropTypes.node,
  iconLeft: PropTypes.node,
  iconRight: PropTypes.node,
  fullWidth: PropTypes.bool,
  block: PropTypes.bool,
  className: PropTypes.string,
  style: PropTypes.object,
  label: PropTypes.node,
  children: PropTypes.node,
  confirm: PropTypes.string,
  preventDoubleClick: PropTypes.bool,
  debounceMs: PropTypes.number,
  trackEvent: PropTypes.string,
  trackingData: PropTypes.object,
};

export default Button;
