import React from 'react';

function BrandLogo({ compact = false }) {
  return (
    <div className="d-inline-flex align-items-center gap-2">
      <div
        style={{
          width: compact ? 32 : 40,
          height: compact ? 32 : 40,
          backgroundColor: '#ffffff',
          color: '#002b5c',
          border: '2px solid #ffcc00',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          fontWeight: 800,
          fontSize: compact ? 13 : 16,
          letterSpacing: '0.5px',
          flexShrink: 0,
        }}
      >
        SL
      </div>
      <div style={{ lineHeight: 1.15 }}>
        <div style={{ fontWeight: 700, fontSize: compact ? 14 : 16, color: '#ffffff' }}>
          SL IT Solutions
        </div>
        {!compact && (
          <div style={{ fontSize: 11, color: '#cbd9ec' }}>
            SL Project Documentation Generator
          </div>
        )}
      </div>
    </div>
  );
}

export default React.memo(BrandLogo);
