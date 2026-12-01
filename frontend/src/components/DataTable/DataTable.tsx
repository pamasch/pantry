import type { ReactNode } from 'react';
import Paper from '@mui/material/Paper';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableContainer from '@mui/material/TableContainer';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import Typography from '@mui/material/Typography';

export interface DataTableColumn<T> {
  /** Unique key for this column, also used as the React key for cells. */
  key: string;
  header: ReactNode;
  render: (row: T) => ReactNode;
  align?: 'start' | 'end';
}

export interface DataTableProps<T> {
  columns: DataTableColumn<T>[];
  rows: T[];
  /** Stable identity for each row, used as the React key. */
  rowKey: (row: T) => string | number;
  emptyMessage?: ReactNode;
  /** Optional per-row data-state, e.g. for an expiry traffic light on the row itself. */
  rowState?: (row: T) => string | undefined;
}

/**
 * A generic table: callers describe columns once (header + how to render a
 * cell from a row of type T) instead of hand-writing a table per feature.
 * Used for both the pantry and recipe-ranking views with completely
 * different row shapes. MUI supplies the table primitives; the typed
 * column API is this component's own.
 */
export function DataTable<T>({ columns, rows, rowKey, emptyMessage, rowState }: DataTableProps<T>) {
  if (rows.length === 0) {
    return (
      <Typography sx={{ color: 'text.secondary', fontStyle: 'italic', py: 2 }}>
        {emptyMessage ?? 'Nothing to show yet.'}
      </Typography>
    );
  }

  const alignOf = (column: DataTableColumn<T>) => (column.align === 'end' ? 'right' : 'left');

  return (
    <TableContainer component={Paper} variant="outlined">
      <Table size="small">
        <TableHead>
          <TableRow>
            {columns.map((column) => (
              <TableCell
                key={column.key}
                align={alignOf(column)}
                sx={{
                  color: 'text.secondary',
                  fontWeight: 600,
                  fontSize: '0.75rem',
                  textTransform: 'uppercase',
                  letterSpacing: '0.03em',
                }}
              >
                {column.header}
              </TableCell>
            ))}
          </TableRow>
        </TableHead>
        <TableBody>
          {rows.map((row) => (
            <TableRow
              key={rowKey(row)}
              data-state={rowState?.(row)}
              sx={(theme) => ({
                '&:last-child td': { borderBottom: 0 },
                '&[data-state="expired"]': {
                  backgroundColor: theme.alpha((theme.vars ?? theme).palette.error.main, 0.06),
                },
              })}
            >
              {columns.map((column) => (
                <TableCell key={column.key} align={alignOf(column)}>
                  {column.render(row)}
                </TableCell>
              ))}
            </TableRow>
          ))}
        </TableBody>
      </Table>
    </TableContainer>
  );
}
