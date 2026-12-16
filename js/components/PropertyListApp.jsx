const { useState, useEffect, useCallback } = React;

function PropertyCard({ property, onToggleInterest, togglingId }) {
  const isToggling = togglingId === property.id;
  return (
    <div className="col-md-6 col-lg-4">
      <div className="card property-card h-100 border-0 shadow-sm overflow-hidden">
        <div className="position-relative">
          <img
            src={property.image_url}
            className="card-img-top property-img"
            alt={property.name}
          />
          <span className={`badge gender-badge gender-${property.gender} position-absolute top-0 start-0 m-3 text-capitalize`}>
            {property.gender}
          </span>
          <button
            type="button"
            className="interest-pill-btn position-absolute top-0 end-0 m-3"
            title={property.is_interested ? "Remove from shortlist" : "Mark as interested"}
            onClick={() => onToggleInterest(property.id)}
            disabled={isToggling}
          >
            {isToggling ? (
              <span className="spinner-border spinner-border-sm text-danger" role="status"></span>
            ) : (
              <i className={`bi ${property.is_interested ? "bi-heart-fill text-danger" : "bi-heart text-dark"} fs-5`}></i>
            )}
          </button>
          <span className="badge bg-dark bg-opacity-75 position-absolute bottom-0 start-0 m-3">
            <i className="bi bi-star-fill text-warning me-1"></i>
            {Number(property.rating).toFixed(1)}
          </span>
        </div>

        <div className="card-body d-flex flex-column">
          <div className="d-flex justify-content-between align-items-center mb-1">
            <span className="small text-primary fw-semibold">
              <i className="bi bi-geo-alt me-1"></i>{property.city}
            </span>
            <span className="small text-muted">
              <i className="bi bi-heart-fill text-danger me-1"></i>
              {property.interested_count} interested
            </span>
          </div>

          <h5 className="card-title fw-bold mb-1">{property.name}</h5>
          <p className="text-muted small mb-3">{property.address}</p>

          <div className="d-flex flex-wrap gap-1 mb-3 flex-grow-1 align-content-start">
            {(property.amenities || []).slice(0, 4).map((am, idx) => (
              <span key={idx} className="badge bg-light text-secondary border fw-normal">
                <i className={`bi ${am.icon} me-1 text-primary`}></i>{am.name}
              </span>
            ))}
          </div>

          <div className="d-flex justify-content-between align-items-center pt-3 border-top">
            <div>
              <span className="fs-5 fw-bold text-dark">₹{Number(property.price).toLocaleString("en-IN")}</span>
              <span className="text-muted small"> / month</span>
            </div>
            <a href={`property_detail.php?id=${property.id}`} className="btn btn-primary btn-sm px-3">
              View Details
            </a>
          </div>
        </div>
      </div>
    </div>
  );
}

function PropertyListApp({ initialCity, initialGender }) {
  const [city, setCity] = useState(initialCity || "");
  const [gender, setGender] = useState(initialGender || "");
  const [maxPrice, setMaxPrice] = useState("20000");
  const [search, setSearch] = useState("");
  const [sort, setSort] = useState("rating_desc");

  const [cities, setCities] = useState(["Delhi", "Mumbai", "Bengaluru", "Hyderabad", "Pune"]);
  const [properties, setProperties] = useState([]);
  const [loading, setLoading] = useState(true);
  const [togglingId, setTogglingId] = useState(null);
  const [error, setError] = useState("");

  const fetchProperties = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const params = new URLSearchParams();
      if (city) params.set("city", city);
      if (gender) params.set("gender", gender);
      if (maxPrice) params.set("max_price", maxPrice);
      if (search.trim()) params.set("search", search.trim());
      if (sort) params.set("sort", sort);

      const res = await fetch(`api/get_properties.php?${params.toString()}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" }
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.message || "Failed to load");

      setProperties(data.properties || []);
      if (data.cities && data.cities.length) setCities(data.cities);
    } catch (err) {
      setError(err.message || "Unable to fetch properties.");
    } finally {
      setLoading(false);
    }
  }, [city, gender, maxPrice, search, sort]);

  useEffect(() => {
    const timer = setTimeout(fetchProperties, 180);
    return () => clearTimeout(timer);
  }, [fetchProperties]);

  const handleToggleInterest = async (propertyId) => {
    setTogglingId(propertyId);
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

      if (data.auth_required) {
        window.PGLife.showToast(data.message, "warning");
        window.PGLife.openLoginModal();
        return;
      }

      if (data.success) {
        setProperties((prev) =>
          prev.map((p) =>
            p.id === propertyId
              ? { ...p, is_interested: data.is_interested, interested_count: data.interested_count }
              : p
          )
        );
        window.PGLife.updateNavbarShortlistCount(data.shortlist_total);
        window.PGLife.showToast(data.message, data.is_interested ? "success" : "secondary");
      }
    } catch {
      window.PGLife.showToast("Network error while updating shortlist.", "danger");
    } finally {
      setTogglingId(null);
    }
  };

  const resetFilters = () => {
    setCity("");
    setGender("");
    setMaxPrice("20000");
    setSearch("");
    setSort("rating_desc");
  };

  return (
    <div>
      {/* Filter Bar */}
      <div className="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
        <div className="row g-3 align-items-end">
          <div className="col-md-3">
            <label className="form-label small fw-semibold">City</label>
            <select className="form-select" value={city} onChange={(e) => setCity(e.target.value)}>
              <option value="">All Cities</option>
              {cities.map((c) => (
                <option key={c} value={c}>{c}</option>
              ))}
            </select>
          </div>

          <div className="col-md-2">
            <label className="form-label small fw-semibold">Gender</label>
            <select className="form-select" value={gender} onChange={(e) => setGender(e.target.value)}>
              <option value="">Any</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="unisex">Unisex</option>
            </select>
          </div>

          <div className="col-md-3">
            <label className="form-label small fw-semibold d-flex justify-content-between">
              <span>Max Budget</span>
              <span className="text-primary">₹{Number(maxPrice).toLocaleString("en-IN")}/mo</span>
            </label>
            <input
              type="range"
              className="form-range"
              min="6000"
              max="20000"
              step="500"
              value={maxPrice}
              onChange={(e) => setMaxPrice(e.target.value)}
            />
          </div>

          <div className="col-md-2">
            <label className="form-label small fw-semibold">Sort By</label>
            <select className="form-select" value={sort} onChange={(e) => setSort(e.target.value)}>
              <option value="rating_desc">Highest Rated</option>
              <option value="price_asc">Price: Low to High</option>
              <option value="price_desc">Price: High to Low</option>
            </select>
          </div>

          <div className="col-md-2">
            <label className="form-label small fw-semibold">Search</label>
            <input
              type="text"
              className="form-control"
              placeholder="Locality / PG..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
            />
          </div>
        </div>
      </div>

      {/* Status Bar */}
      <div className="d-flex justify-content-between align-items-center mb-3">
        <div className="small text-muted">
          {loading ? (
            <span><span className="spinner-border spinner-border-sm text-primary me-2"></span>Updating results...</span>
          ) : (
            <span>Showing <strong>{properties.length}</strong> matching PG properties</span>
          )}
        </div>
        {(city || gender || maxPrice !== "20000" || search) && (
          <button className="btn btn-link btn-sm text-decoration-none p-0" onClick={resetFilters}>
            <i className="bi bi-arrow-counterclockwise me-1"></i>Reset Filters
          </button>
        )}
      </div>

      {error && <div className="alert alert-danger">{error}</div>}

      {/* Property Grid or Loading Skeletons */}
      {loading ? (
        <div className="row g-4">
          {[1, 2, 3].map((n) => (
            <div key={n} className="col-md-6 col-lg-4">
              <div className="skeleton-card"></div>
            </div>
          ))}
        </div>
      ) : properties.length === 0 ? (
        <div className="text-center py-5 bg-light rounded-4">
          <i className="bi bi-search fs-1 text-muted"></i>
          <h5 className="fw-bold mt-2">No matching PGs found</h5>
          <p className="text-muted small mb-3">Try increasing your budget or clearing one of the active filters.</p>
          <button className="btn btn-primary btn-sm" onClick={resetFilters}>Show All Properties</button>
        </div>
      ) : (
        <div className="row g-4">
          {properties.map((prop) => (
            <PropertyCard
              key={prop.id}
              property={prop}
              onToggleInterest={handleToggleInterest}
              togglingId={togglingId}
            />
          ))}
        </div>
      )}
    </div>
  );
}

const rootEl = document.getElementById("react-property-list-root");
if (rootEl) {
  ReactDOM.createRoot(rootEl).render(
    <PropertyListApp
      initialCity={rootEl.dataset.initialCity}
      initialGender={rootEl.dataset.initialGender}
    />
  );
}
