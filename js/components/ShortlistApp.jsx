const { useState, useEffect } = React;

function ShortlistApp() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [removingId, setRemovingId] = useState(null);

  useEffect(() => {
    fetch("api/get_shortlist.php", { headers: { "X-Requested-With": "XMLHttpRequest" } })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) setItems(data.properties || []);
      })
      .finally(() => setLoading(false));
  }, []);

  const handleRemove = async (propertyId) => {
    setRemovingId(propertyId);
    try {
      const res = await fetch("api/toggle_interest.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-Requested-With": "XMLHttpRequest"
        },
        body: new URLSearchParams({ property_id: propertyId })
      });
      const data = await res.json();
      if (data.success) {
        setItems((prev) => prev.filter((item) => item.id !== propertyId));
        window.PGLife.updateNavbarShortlistCount(data.shortlist_total);
        window.PGLife.showToast(data.message, "secondary");
      }
    } finally {
      setRemovingId(null);
    }
  };

  if (loading) {
    return (
      <div className="row g-4">
        {[1, 2].map((n) => (
          <div key={n} className="col-md-6 col-lg-4"><div className="skeleton-card"></div></div>
        ))}
      </div>
    );
  }

  if (items.length === 0) {
    return (
      <div className="text-center py-5 bg-light rounded-4">
        <i className="bi bi-heart fs-1 text-muted"></i>
        <h5 className="fw-bold mt-2">Your shortlist is empty</h5>
        <p className="text-muted small mb-3">Explore PGs and tap the heart icon to save your favorite options.</p>
        <a href="property_list.php" className="btn btn-primary btn-sm">Explore PGs</a>
      </div>
    );
  }

  return (
    <div className="row g-4">
      {items.map((prop) => (
        <div key={prop.id} className="col-md-6 col-lg-4">
          <div className="card property-card h-100 border-0 shadow-sm overflow-hidden">
            <img src={prop.image_url} className="card-img-top property-img" alt={prop.name} />
            <div className="card-body d-flex flex-column">
              <div className="d-flex justify-content-between align-items-center mb-1">
                <span className="small text-primary fw-semibold">{prop.city}</span>
                <span className="badge bg-warning-subtle text-dark">
                  <i className="bi bi-star-fill text-warning me-1"></i>{Number(prop.rating).toFixed(1)}
                </span>
              </div>
              <h5 className="fw-bold mb-1">{prop.name}</h5>
              <p className="text-muted small mb-3 flex-grow-1">{prop.address}</p>
              <div className="d-flex justify-content-between align-items-center pt-3 border-top">
                <span className="fw-bold">₹{Number(prop.price).toLocaleString("en-IN")}/mo</span>
                <div className="d-flex gap-2">
                  <button
                    className="btn btn-outline-danger btn-sm"
                    disabled={removingId === prop.id}
                    onClick={() => handleRemove(prop.id)}
                  >
                    {removingId === prop.id ? "..." : <i className="bi bi-trash"></i>}
                  </button>
                  <a href={`property_detail.php?id=${prop.id}`} className="btn btn-primary btn-sm">View</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      ))}
    </div>
  );
}

const shortlistRoot = document.getElementById("react-shortlist-root");
if (shortlistRoot) {
  ReactDOM.createRoot(shortlistRoot).render(<ShortlistApp />);
}
