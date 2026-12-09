import React from 'react';
import { AlertTriangle } from 'lucide-react';

export default function DisclaimerBanner() {
  return (
    <div
      role="banner"
      data-testid="simulator-disclaimer"
      className="bg-amber-50 border-b border-amber-300 text-amber-900 px-4 py-2 text-xs sm:text-sm font-medium flex items-center justify-center gap-2 text-center"
    >
      <AlertTriangle className="w-4 h-4 shrink-0 text-amber-600" />
      <span>
        SIMULATOR PEMBELAJARAN – Data sintetis. Bukan pengganti prosedur hukum yang sebenarnya.
      </span>
    </div>
  );
}
