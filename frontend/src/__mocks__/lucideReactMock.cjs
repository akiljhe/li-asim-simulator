const React = require('react');

const handler = {
  get: (_, prop) => {
    if (prop === '__esModule') return true;
    const Icon = (props) => React.createElement('svg', { 'data-testid': `icon-${String(prop)}`, ...props });
    Icon.displayName = String(prop);
    return Icon;
  },
};

module.exports = new Proxy({}, handler);
