import { cleanup } from '@testing-library/react';
import { afterEach } from 'vitest';

// globals: false → Testing Library cannot register its automatic cleanup.
afterEach(() => cleanup());
