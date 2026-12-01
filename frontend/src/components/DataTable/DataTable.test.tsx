import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderWithTheme } from '../../test/render';
import { DataTable, type DataTableColumn } from './DataTable';

interface Row {
  id: number;
  name: string;
  state: string;
}

const columns: DataTableColumn<Row>[] = [
  { key: 'name', header: 'Name', render: (row) => row.name },
];

describe('DataTable', () => {
  it('renders one row per item, in order', () => {
    const rows: Row[] = [
      { id: 1, name: 'Flour', state: 'fresh' },
      { id: 2, name: 'Milk', state: 'expired' },
    ];

    renderWithTheme(<DataTable columns={columns} rows={rows} rowKey={(r) => r.id} />);

    const cells = screen.getAllByRole('cell');
    expect(cells.map((cell) => cell.textContent)).toEqual(['Flour', 'Milk']);
  });

  it('shows the empty message when there are no rows', () => {
    renderWithTheme(<DataTable columns={columns} rows={[]} rowKey={(r) => r.id} emptyMessage="Nothing here" />);

    expect(screen.getByText('Nothing here')).toBeInTheDocument();
    expect(screen.queryByRole('table')).not.toBeInTheDocument();
  });

  it('sets data-state on each row from rowState', () => {
    const rows: Row[] = [{ id: 1, name: 'Flour', state: 'expired' }];

    renderWithTheme(<DataTable columns={columns} rows={rows} rowKey={(r) => r.id} rowState={(r) => r.state} />);

    expect(screen.getByRole('row', { name: 'Flour' })).toHaveAttribute('data-state', 'expired');
  });
});
